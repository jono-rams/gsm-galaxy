<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Shipping;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CheckoutOrderService
{
    public const float FREE_EXPRESS_THRESHOLD_TTD = 5000.00;

    /**
     * Calculate server-side cart totals, VIP discount, shipping, and estimated XP.
     *
     * @param  Collection<int, Cart>  $cartItems
     * @return array{subtotal_ttd: float, vip_tier: string, discount_percent: int, discount_ttd: float, net_subtotal_ttd: float, shipping_ttd: float, total_ttd: float, estimated_xp: int}
     */
    public function calculateCartTotals(Collection $cartItems, User $user, ?Shipping $shipping = null): array
    {
        $subtotalTtd = round((float) $cartItems->sum(fn (Cart $item): float => $item->getSubtotalTtd()), 2);
        $vipTier = $user->vip_tier ?? 'Bronze';
        $discountPercent = $user->getVipDiscountPercentage();
        $discountTtd = round($subtotalTtd * ($discountPercent / 100), 2);
        $netSubtotalTtd = max(0.0, round($subtotalTtd - $discountTtd, 2));
        $shippingTtd = $shipping ? round((float) $shipping->price, 2) : 0.0;
        $totalTtd = round($netSubtotalTtd + $shippingTtd, 2);
        // Award 100 XP per TT$1,000 of net spend (after VIP discount), with a 50 XP floor for smaller orders
        $estimatedXp = $netSubtotalTtd > 0
            ? max(50, (int) floor($netSubtotalTtd / 1000) * 100)
            : 0;

        return [
            'subtotal_ttd' => $subtotalTtd,
            'vip_tier' => $vipTier,
            'discount_percent' => $discountPercent,
            'discount_ttd' => $discountTtd,
            'net_subtotal_ttd' => $netSubtotalTtd,
            'shipping_ttd' => $shippingTtd,
            'total_ttd' => $totalTtd,
            'estimated_xp' => $estimatedXp,
        ];
    }

    /**
     * Determine whether the customer qualifies for Free Express Shipping (shipping ID 3).
     */
    public function qualifiesForFreeExpress(User $user, float $netSubtotalTtd): bool
    {
        return $user->getVipDiscountPercentage() >= 5 || $netSubtotalTtd >= self::FREE_EXPRESS_THRESHOLD_TTD;
    }

    /**
     * Retrieve eligible shipping options for the customer.
     *
     * @return Collection<int, Shipping>
     */
    public function getEligibleShippingOptions(User $user, float $netSubtotalTtd): Collection
    {
        $qualifiesFreeExpress = $this->qualifiesForFreeExpress($user, $netSubtotalTtd);

        return Shipping::query()
            ->orderBy('id')
            ->get()
            ->filter(function (Shipping $shipping) use ($qualifiesFreeExpress): bool {
                if ((int) $shipping->id === 3) {
                    return $qualifiesFreeExpress;
                }

                return true;
            })
            ->values();
    }

    /**
     * Atomically finalize an order payment: decrement stock, award XP, promote VIP tier, and clear cart.
     */
    public function finalizeOrderPayment(Order $order, User $user): Order
    {
        // Wrap stock deduction, XP award, and cart clearing in one transaction so partial failures roll back cleanly
        return DB::transaction(function () use ($order, $user): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Guard against double stock deduction or duplicate XP if the receipt URL is refreshed
            if ($lockedOrder->payment_status === 'paid') {
                return $lockedOrder->load(['order_products.product', 'order_products.firmwareVariant', 'shipping']);
            }

            $lockedOrder->load(['order_products.product', 'order_products.firmwareVariant']);

            foreach ($lockedOrder->order_products as $lineItem) {
                $qty = max(1, (int) $lineItem->quantity);

                if ($lineItem->firmwareVariant) {
                    $newVariantStock = max(0, (int) $lineItem->firmwareVariant->stock_quantity - $qty);
                    $lineItem->firmwareVariant->update(['stock_quantity' => $newVariantStock]);
                }

                if ($lineItem->product) {
                    $newStockQty = max(0, (int) $lineItem->product->stock_quantity - $qty);
                    $newLegacyQty = max(0, (int) $lineItem->product->quantity - $qty);
                    $lineItem->product->update([
                        'stock_quantity' => $newStockQty,
                        'quantity' => $newLegacyQty,
                    ]);
                }
            }

            $netSubtotal = max(0.0, (float) $lockedOrder->subtotal_ttd - (float) $lockedOrder->discount_ttd);
            $xpEarned = $lockedOrder->xp_earned > 0
                ? (int) $lockedOrder->xp_earned
                : max(50, (int) floor($netSubtotal / 1000) * 100);

            $lockedOrder->update([
                'payment_status' => 'paid',
                'order_status' => 'Processing',
                'xp_earned' => $xpEarned,
            ]);

            $user->awardXp(
                $xpEarned,
                'purchase_completed',
                "Completed GSM Galaxy order {$lockedOrder->order_no}"
            );

            $user->cartItems()->delete();

            return $lockedOrder->fresh(['order_products.product', 'order_products.firmwareVariant', 'shipping']);
        });
    }
}
