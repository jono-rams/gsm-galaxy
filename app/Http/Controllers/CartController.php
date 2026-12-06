<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Cart;
use App\Models\FirmwareVariant;
use App\Models\Product;
use App\Services\CheckoutOrderService;
use App\Traits\PhpFlasher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    use PhpFlasher;

    public function __construct(public CheckoutOrderService $checkoutOrderService) {}

    /**
     * Display the authenticated customer's persistent shopping cart.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $cartItems = Cart::with(['product', 'firmwareVariant'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get();

        $totals = $this->checkoutOrderService->calculateCartTotals($cartItems, $user);
        $qualifiesFreeExpress = $this->checkoutOrderService->qualifiesForFreeExpress($user, $totals['net_subtotal_ttd']);

        return view('cart.index', compact('cartItems', 'totals', 'qualifiesFreeExpress'));
    }

    /**
     * Add a handset and selected regional ROM variant to the persistent cart.
     */
    public function store(StoreCartItemRequest $request): RedirectResponse
    {
        $user = $request->user();
        $product = Product::with('firmwareVariants')
            ->where('status', 'active')
            ->findOrFail((int) $request->validated('product_id'));

        $variant = null;
        if ($request->filled('firmware_variant_id')) {
            $variant = FirmwareVariant::query()
                ->where('id', (int) $request->validated('firmware_variant_id'))
                ->where('product_id', $product->id)
                ->first();
        }

        if (! $variant) {
            $variant = $product->firmwareVariants->firstWhere('rom_type', 'Global')
                ?? $product->firmwareVariants->first();
        }

        // Enforce CN ROM warning server-side as well, not just in the front-end modal
        if ($variant && $variant->isChineseRom() && ! $request->boolean('cn_disclaimer_acknowledged')) {
            return redirect()->back()->with(
                'alert_error',
                'You must acknowledge the Chinese (CN) ROM compatibility disclaimer before adding this variant to your cart.'
            );
        }

        $availableStock = $variant
            ? (int) $variant->stock_quantity
            : (int) ($product->stock_quantity ?: $product->quantity);

        if ($availableStock <= 0) {
            return redirect()->back()->with('alert_error', 'This handset configuration is currently out of stock.');
        }

        $requestedQty = (int) $request->validated('quantity');

        $existingItem = Cart::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('firmware_variant_id', $variant?->id)
            ->first();

        $newQty = ($existingItem ? (int) $existingItem->quantity : 0) + $requestedQty;
        if ($newQty > $availableStock) {
            return redirect()->back()->with(
                'alert_warning',
                "Only {$availableStock} unit(s) available in stock for this regional ROM configuration."
            );
        }

        if ($existingItem) {
            $existingItem->update(['quantity' => $newQty]);
        } else {
            Cart::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'firmware_variant_id' => $variant?->id,
                'quantity' => $requestedQty,
            ]);
        }

        $label = $product->model_name ?? $product->title;
        $romLabel = $variant ? " ({$variant->rom_type} ROM)" : '';

        return redirect()->route('cart.index')->with('alert_success', "{$label}{$romLabel} added to your shopping cart.");
    }

    /**
     * Quick-add a handset's default Global/first variant from the storefront catalogue.
     */
    public function addToCartFromStore(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $product = Product::with('firmwareVariants')
            ->where('status', 'active')
            ->findOrFail($id);

        $variant = $product->firmwareVariants->firstWhere('rom_type', 'Global')
            ?? $product->firmwareVariants->firstWhere('rom_type', 'EEA')
            ?? $product->firmwareVariants->first();

        // Don't automatically add a CN-only phone from a product card. Instead, send the user to the disclaimer first
        if ($variant && $variant->isChineseRom()) {
            return redirect()->route('store.details', $product->id)->with(
                'alert_warning',
                'Please review and acknowledge the Chinese (CN) ROM compatibility disclaimer on the handset page before adding to cart.'
            );
        }

        $availableStock = $variant
            ? (int) $variant->stock_quantity
            : (int) ($product->stock_quantity ?: $product->quantity);

        if ($availableStock <= 0) {
            return redirect()->back()->with('alert_error', 'This smartphone is currently out of stock.');
        }

        $existingItem = Cart::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('firmware_variant_id', $variant?->id)
            ->first();

        $newQty = ($existingItem ? (int) $existingItem->quantity : 0) + 1;
        if ($newQty > $availableStock) {
            return redirect()->back()->with('alert_warning', "Only {$availableStock} unit(s) available in stock.");
        }

        if ($existingItem) {
            $existingItem->update(['quantity' => $newQty]);
        } else {
            Cart::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'firmware_variant_id' => $variant?->id,
                'quantity' => 1,
            ]);
        }

        $label = $product->model_name ?? $product->title;

        return redirect()->route('cart.index')->with('alert_success', "{$label} added to your shopping cart.");
    }

    /**
     * Update the quantity of a cart line item owned by the authenticated user.
     */
    public function update(UpdateCartItemRequest $request, int $id): RedirectResponse
    {
        $cartItem = Cart::with(['product', 'firmwareVariant'])
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $availableStock = $cartItem->firmwareVariant
            ? (int) $cartItem->firmwareVariant->stock_quantity
            : (int) ($cartItem->product?->stock_quantity ?: $cartItem->product?->quantity ?? 0);

        $newQty = (int) $request->validated('quantity');
        if ($availableStock > 0 && $newQty > $availableStock) {
            return redirect()->route('cart.index')->with(
                'alert_warning',
                "Only {$availableStock} unit(s) available for this handset variant."
            );
        }

        $cartItem->update(['quantity' => $newQty]);

        return redirect()->route('cart.index')->with('alert_success', 'Cart quantity updated.');
    }

    /**
     * Remove a line item from the authenticated user's cart.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $cartItem = Cart::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $cartItem->delete();

        return redirect()->route('cart.index')->with('alert_success', 'Item removed from your shopping cart.');
    }
}
