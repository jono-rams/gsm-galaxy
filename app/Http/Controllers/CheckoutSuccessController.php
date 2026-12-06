<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CheckoutOrderService;
use App\Services\StripeCheckoutService;
use App\Traits\PhpFlasher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckoutSuccessController extends Controller
{
    use PhpFlasher;

    public function __construct(
        public CheckoutOrderService $checkoutOrderService,
        public StripeCheckoutService $stripeCheckoutService
    ) {}

    /**
     * Verify Stripe payment and display the printable order confirmation receipt.
     */
    public function index(Request $request, string $id): View|RedirectResponse
    {
        $user = $request->user();

        $order = Order::with(['order_products.product', 'order_products.firmwareVariant', 'shipping'])
            ->where(function ($query) use ($id): void {
                $query->where('payment_id', $id)
                    ->orWhere('order_no', $id);

                if (ctype_digit($id)) {
                    $query->orWhere('id', (int) $id);
                }
            })
            ->firstOrFail();

        // Ownership check (prevents one customer from viewing another customer's receipt by guessing the URL)
        if ((int) $order->user_id !== (int) $user->id) {
            abort(403, 'You are not authorized to view this order receipt.');
        }

        // Always verify payment status directly with Stripe's API rather than trusting the success redirect URL
        if ($order->payment_provider === 'stripe' && $order->payment_status === 'unpaid') {
            $session = $this->stripeCheckoutService->retrieveSession((string) $order->payment_id);

            if (! $session || ($session['payment_status'] ?? null) !== 'paid') {
                return redirect()->route('checkout.index')->with(
                    'alert_warning',
                    'Your Stripe payment has not been confirmed yet. Please complete payment to finalize your order.'
                );
            }

            $order = $this->checkoutOrderService->finalizeOrderPayment($order, $user);
        }

        return view('orders.confirmation', [
            'order' => $order,
            'isReceiptConfirmation' => true,
        ]);
    }
}
