<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCheckoutRequest;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Shipping;
use App\Services\CheckoutOrderService;
use App\Services\StripeCheckoutService;
use App\Traits\PhpFlasher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CheckoutController extends Controller
{
    use PhpFlasher;

    /**
     * Standard Trinidad & Tobago cities and boroughs for local delivery.
     *
     * @var list<string>
     */
    public const array TT_CITIES = [
        'Port of Spain',
        'San Fernando',
        'Chaguanas',
        'Arima',
        'Diego Martin',
        'Tunapuna / Piarco',
        'Couva / Tabaquite',
        'Point Fortin',
        'Sangre Grande',
        'Princes Town',
        'Scarborough (Tobago)',
    ];

    public function __construct(
        public CheckoutOrderService $checkoutOrderService,
        public StripeCheckoutService $stripeCheckoutService
    ) {}

    /**
     * Display the Trinidad & Tobago checkout page with shipping tiers and VIP discount breakdown.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $cartItems = Cart::with(['product', 'firmwareVariant'])
            ->where('user_id', $user->id)
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('alert_warning', 'Your shopping cart is empty. Add a handset before checking out.');
        }

        $baseTotals = $this->checkoutOrderService->calculateCartTotals($cartItems, $user);
        $shippingOptions = $this->checkoutOrderService->getEligibleShippingOptions($user, $baseTotals['net_subtotal_ttd']);
        $qualifiesFreeExpress = $this->checkoutOrderService->qualifiesForFreeExpress($user, $baseTotals['net_subtotal_ttd']);
        $defaultShipping = $shippingOptions->firstWhere('id', 3) ?? $shippingOptions->first();
        $totals = $this->checkoutOrderService->calculateCartTotals($cartItems, $user, $defaultShipping);

        return view('checkout.index', [
            'cartItems' => $cartItems,
            'totals' => $totals,
            'shippingOptions' => $shippingOptions,
            'defaultShippingId' => $defaultShipping?->id,
            'qualifiesFreeExpress' => $qualifiesFreeExpress,
            'cities' => self::TT_CITIES,
            'stripeConfigured' => $this->stripeCheckoutService->isConfigured(),
        ]);
    }

    /**
     * Process checkout and redirect to Stripe Checkout.
     */
    public function process(StoreCheckoutRequest $request): RedirectResponse
    {
        $user = $request->user();
        $cartItems = Cart::with(['product', 'firmwareVariant'])
            ->where('user_id', $user->id)
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('alert_warning', 'Your shopping cart is empty.');
        }

        foreach ($cartItems as $item) {
            $availableStock = $item->firmwareVariant
                ? (int) $item->firmwareVariant->stock_quantity
                : (int) ($item->product?->stock_quantity ?: $item->product?->quantity ?? 0);

            if ($availableStock < (int) $item->quantity) {
                $name = $item->product?->model_name ?? $item->product?->title ?? 'Selected handset';

                return redirect()->route('cart.index')->with(
                    'alert_error',
                    "Insufficient stock for {$name}. Only {$availableStock} unit(s) remaining."
                );
            }
        }

        $shipping = Shipping::findOrFail((int) $request->validated('shipping_id'));
        $baseTotals = $this->checkoutOrderService->calculateCartTotals($cartItems, $user);

        if ((int) $shipping->id === 3 && ! $this->checkoutOrderService->qualifiesForFreeExpress($user, $baseTotals['net_subtotal_ttd'])) {
            return redirect()->route('checkout.index')->with(
                'alert_warning',
                'Free Express Shipping is unlocked for Silver/Gold VIP members or orders over TT$5,000.00.'
            );
        }

        $totals = $this->checkoutOrderService->calculateCartTotals($cartItems, $user, $shipping);

        if (! $this->stripeCheckoutService->isConfigured()) {
            return redirect()->route('checkout.index')->with(
                'alert_error',
                'Stripe payment is not currently configured. Please set STRIPE_SECRET in your environment.'
            );
        }

        $orderNo = 'GSM-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));

        // Create the order as unpaid first; stock deduction and XP happen only after Stripe confirms payment
        $order = DB::transaction(function () use ($request, $user, $cartItems, $shipping, $totals, $orderNo): Order {
            $order = Order::create([
                'user_id' => $user->id,
                'order_no' => $orderNo,
                'order_number' => $orderNo,
                'subtotal' => min(99999.99, $totals['subtotal_ttd']),
                'subtotal_ttd' => $totals['subtotal_ttd'],
                'discount_ttd' => $totals['discount_ttd'],
                'total' => min(99999.99, $totals['total_ttd']),
                'total_ttd' => $totals['total_ttd'],
                'xp_earned' => $totals['estimated_xp'],
                'payment_provider' => 'stripe',
                'payment_id' => 'pending',
                'shipping_id' => $shipping->id,
                'shipping_address_id' => null,
                'billing_address_id' => null,
                'payment_status' => 'unpaid',
                'order_status' => 'Processing',
                'delivery_address' => (string) $request->validated('delivery_address'),
                'delivery_city' => (string) $request->validated('delivery_city'),
                'contact_phone' => (string) $request->validated('contact_phone'),
            ]);

            foreach ($cartItems as $item) {
                $unitPrice = $item->getUnitPriceTtd();
                OrderProduct::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'firmware_variant_id' => $item->firmware_variant_id,
                    'user_id' => $user->id,
                    'price' => min(99999.99, $unitPrice),
                    'unit_price_ttd' => $unitPrice,
                    'quantity' => (int) $item->quantity,
                ]);
            }

            return $order;
        });

        try {
            $session = $this->stripeCheckoutService->createSession(
                $order,
                $cartItems,
                $shipping,
                $totals['discount_percent'],
                $user
            );
        } catch (RuntimeException $exception) {
            $order->delete();

            return redirect()->route('checkout.index')->with(
                'alert_error',
                'Stripe Checkout error: '.$exception->getMessage()
            );
        }

        $order->update(['payment_id' => $session['id']]);

        return redirect()->away($session['url']);
    }
}
