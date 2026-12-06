<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Shipping;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StripeCheckoutService
{
    /**
     * Determine whether a Stripe secret key is configured.
     */
    public function isConfigured(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    /**
     * Resolve the configured Stripe shipping rate ID for a shipping record.
     */
    public function resolveStripeShippingRateId(?Shipping $shipping): ?string
    {
        if (! $shipping) {
            return null;
        }

        if (filled($shipping->stripe_id)) {
            return (string) $shipping->stripe_id;
        }

        $configured = config("services.stripe.shipping_id_{$shipping->id}");

        return filled($configured) ? (string) $configured : null;
    }

    /**
     * Create a Stripe Checkout Session for an unpaid order.
     *
     * @param  Collection<int, Cart>  $cartItems
     * @return array{id: string, url: string}
     */
    public function createSession(
        Order $order,
        Collection $cartItems,
        ?Shipping $shipping,
        int $vipDiscountPercent,
        User $user
    ): array {
        $secret = (string) config('services.stripe.secret');
        if ($secret === '') {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        $currency = strtolower((string) config('services.stripe.currency', 'ttd'));
        $discountMultiplier = max(0.0, 1 - ($vipDiscountPercent / 100));

        // Swap in Stripe's literal {CHECKOUT_SESSION_ID} token after route() so Laravel doesn't URL-encode the braces
        $successUrl = str_replace(
            '__SESSION_ID__',
            '{CHECKOUT_SESSION_ID}',
            route('checkout.success', ['id' => '__SESSION_ID__'])
        );

        $payload = [
            'mode' => 'payment',
            'customer_email' => $user->email,
            'client_reference_id' => $order->order_no,
            'success_url' => $successUrl,
            'cancel_url' => route('checkout.index'),
            'metadata' => [
                'order_id' => (string) $order->id,
                'order_no' => (string) $order->order_no,
                'vip_tier' => (string) ($user->vip_tier ?? 'Bronze'),
            ],
            'line_items' => [],
        ];

        foreach ($cartItems as $item) {
            $productName = $item->product?->model_name ?? $item->product?->title ?? 'Smartphone';
            $romLabel = $item->firmwareVariant ? $item->firmwareVariant->rom_type.' ROM' : 'Global ROM';
            // Apply VIP discount to each unit price and convert to cents (Stripe's smallest currency unit)
            $discountedUnitPrice = round($item->getUnitPriceTtd() * $discountMultiplier, 2);

            $description = $vipDiscountPercent > 0
                ? "{$romLabel} ({$user->vip_tier} VIP {$vipDiscountPercent}% discount applied)"
                : $romLabel;

            $payload['line_items'][] = [
                'price_data' => [
                    'currency' => $currency,
                    'product_data' => [
                        'name' => "{$productName} — {$romLabel}",
                        'description' => $description,
                    ],
                    'unit_amount' => max(100, (int) round($discountedUnitPrice * 100)),
                ],
                'quantity' => (int) $item->quantity,
            ];
        }

        // Prefer pre-configured Stripe Shipping Rate IDs from .env, falling back to inline shipping_rate_data
        $stripeShippingRateId = $this->resolveStripeShippingRateId($shipping);
        if ($stripeShippingRateId !== null) {
            $payload['shipping_options'] = [
                ['shipping_rate' => $stripeShippingRateId],
            ];
        } elseif ($shipping && (float) $shipping->price > 0) {
            $payload['shipping_options'] = [
                [
                    'shipping_rate_data' => [
                        'type' => 'fixed_amount',
                        'fixed_amount' => [
                            'amount' => (int) round((float) $shipping->price * 100),
                            'currency' => $currency,
                        ],
                        'display_name' => $shipping->title,
                    ],
                ],
            ];
        }

        // Call Stripe's Checkout Sessions REST API directly via Laravel's HTTP client (no extra SDK required)
        $response = Http::withBasicAuth($secret, '')
            ->asForm()
            ->post('https://api.stripe.com/v1/checkout/sessions', $payload);

        if (! $response->successful()) {
            $message = (string) data_get($response->json(), 'error.message', 'Unable to initialize Stripe Checkout session.');
            throw new RuntimeException($message);
        }

        $sessionId = (string) $response->json('id');
        $checkoutUrl = (string) $response->json('url');

        if ($sessionId === '' || $checkoutUrl === '') {
            throw new RuntimeException('Stripe Checkout did not return a valid session URL.');
        }

        return [
            'id' => $sessionId,
            'url' => $checkoutUrl,
        ];
    }

    /**
     * Retrieve a Stripe Checkout Session by its ID.
     *
     * @return array<string, mixed>|null
     */
    public function retrieveSession(string $sessionId): ?array
    {
        $secret = (string) config('services.stripe.secret');
        if ($secret === '' || $sessionId === '') {
            return null;
        }

        $response = Http::withBasicAuth($secret, '')
            ->get("https://api.stripe.com/v1/checkout/sessions/{$sessionId}");

        if (! $response->successful()) {
            return null;
        }

        $data = $response->json();

        return is_array($data) ? $data : null;
    }
}
