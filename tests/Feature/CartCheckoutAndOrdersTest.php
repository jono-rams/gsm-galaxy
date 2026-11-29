<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\XpLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CartCheckoutAndOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_cart_checkout_or_orders(): void
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));
        $this->get(route('checkout.index'))->assertRedirect(route('login'));
        $this->get(route('orders.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_manage_cart_and_cn_rom_disclaimer_is_enforced_server_side(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create(['xp_points' => 0, 'vip_tier' => 'Bronze']);
        $xiaomi = Product::with('firmwareVariants')->where('model_name', 'Xiaomi 13T Pro (512GB)')->firstOrFail();
        $globalVariant = $xiaomi->firmwareVariants->firstWhere('rom_type', 'Global');
        $cnVariant = $xiaomi->firmwareVariants->firstWhere('rom_type', 'CN');

        $this->actingAs($user)
            ->from(route('store.details', $xiaomi->id))
            ->put(route('cart.store'), [
                'product_id' => $xiaomi->id,
                'firmware_variant_id' => $cnVariant->id,
                'quantity' => 1,
                'cn_disclaimer_acknowledged' => 0,
            ])
            ->assertRedirect(route('store.details', $xiaomi->id))
            ->assertSessionHas('alert_error');

        $this->assertDatabaseCount('cart', 0);

        $this->actingAs($user)
            ->put(route('cart.store'), [
                'product_id' => $xiaomi->id,
                'firmware_variant_id' => $globalVariant->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('alert_success');

        $cartItem = Cart::where('user_id', $user->id)->firstOrFail();
        $this->assertSame($globalVariant->id, $cartItem->firmware_variant_id);
        $this->assertSame(1, $cartItem->quantity);

        $this->actingAs($user)
            ->patch(route('cart.update', $cartItem->id), ['quantity' => 2])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('alert_success');

        $this->assertSame(2, $cartItem->fresh()->quantity);

        $cartPage = $this->actingAs($user)->withoutVite()->get(route('cart.index'));
        $cartPage->assertStatus(200);
        $cartPage->assertSee('Xiaomi 13T Pro (512GB)');
        $cartPage->assertSee('Global ROM');
        $cartPage->assertSee('Bronze VIP Tier');

        $this->actingAs($user)
            ->delete(route('cart.destroy', $cartItem->id))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('alert_success');

        $this->assertDatabaseCount('cart', 0);
    }

    public function test_silver_vip_stripe_checkout_applies_discount_free_express_deducts_stock_and_awards_xp(): void
    {
        $this->seed(DatabaseSeeder::class);

        config([
            'services.stripe.secret' => 'sk_test_gsm_galaxy_silver',
            'services.stripe.shipping_id_3' => 'shr_test_free_express_3',
        ]);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_silver_001',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_silver_001',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_silver_001' => Http::response([
                'id' => 'cs_test_silver_001',
                'status' => 'complete',
                'payment_status' => 'paid',
            ], 200),
        ]);

        $user = User::factory()->create([
            'xp_points' => 300,
            'vip_tier' => 'Silver',
        ]);

        $xiaomi = Product::with('firmwareVariants')->where('model_name', 'Xiaomi 13T Pro (512GB)')->firstOrFail();
        $globalVariant = $xiaomi->firmwareVariants->firstWhere('rom_type', 'Global');
        $initialVariantStock = (int) $globalVariant->stock_quantity;
        $initialProductStock = (int) $xiaomi->stock_quantity;

        Cart::create([
            'user_id' => $user->id,
            'product_id' => $xiaomi->id,
            'firmware_variant_id' => $globalVariant->id,
            'quantity' => 1,
        ]);

        $checkoutPage = $this->actingAs($user)->withoutVite()->get(route('checkout.index'));
        $checkoutPage->assertStatus(200);
        $checkoutPage->assertSee('Free Express Shipping');
        $checkoutPage->assertSee('Silver VIP Discount (5%)');
        $checkoutPage->assertSee('Continue to Stripe Payment');

        $this->actingAs($user)
            ->post(route('checkout.process'), [
                'delivery_address' => '42 Ariapita Avenue, Woodbrook',
                'delivery_city' => 'Port of Spain',
                'contact_phone' => '+1 868-555-0199',
                'shipping_id' => 3,
            ])
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_silver_001');

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('unpaid', $order->payment_status);

        $receiptPage = $this->actingAs($user)->withoutVite()->get(route('checkout.success', 'cs_test_silver_001'));
        $receiptPage->assertStatus(200);
        $receiptPage->assertSee($order->order_no);
        $receiptPage->assertSee('Print Digital Receipt');
        $receiptPage->assertSee('Free Express Shipping');

        $order->refresh();
        $expectedSubtotal = (float) $globalVariant->price_ttd;
        $expectedDiscount = round($expectedSubtotal * 0.05, 2);
        $expectedTotal = round($expectedSubtotal - $expectedDiscount, 2);
        $expectedXp = (int) floor($expectedTotal / 1000) * 100;

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('Processing', $order->order_status);
        $this->assertSame(3, (int) $order->shipping_id);
        $this->assertEquals($expectedSubtotal, (float) $order->subtotal_ttd);
        $this->assertEquals($expectedDiscount, (float) $order->discount_ttd);
        $this->assertEquals($expectedTotal, (float) $order->total_ttd);
        $this->assertSame($expectedXp, (int) $order->xp_earned);

        $this->assertSame($initialVariantStock - 1, (int) $globalVariant->fresh()->stock_quantity);
        $this->assertSame($initialProductStock - 1, (int) $xiaomi->fresh()->stock_quantity);
        $this->assertDatabaseCount('cart', 0);

        $user->refresh();
        $this->assertSame(300 + $expectedXp, $user->xp_points);
        $this->assertSame('Gold', $user->vip_tier);
        $this->assertSame(1, XpLog::where('user_id', $user->id)->where('action_type', 'purchase_completed')->count());

        $historyPage = $this->actingAs($user)->withoutVite()->get(route('orders.index'));
        $historyPage->assertStatus(200);
        $historyPage->assertSee($order->order_no);
        $historyPage->assertSee('Processing');
    }

    public function test_bronze_user_cannot_select_free_express_on_sub_threshold_order(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create(['xp_points' => 0, 'vip_tier' => 'Bronze']);
        $xperia = Product::with('firmwareVariants')->where('model_name', 'Sony Xperia 10 VI')->firstOrFail();
        $variant = $xperia->firmwareVariants->first();

        Cart::create([
            'user_id' => $user->id,
            'product_id' => $xperia->id,
            'firmware_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->post(route('checkout.process'), [
                'delivery_address' => '15 High Street',
                'delivery_city' => 'San Fernando',
                'contact_phone' => '+1 868-555-0144',
                'shipping_id' => 3,
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('alert_warning');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_stripe_checkout_creates_session_and_finalizes_idempotently_on_success_callback(): void
    {
        $this->seed(DatabaseSeeder::class);

        config([
            'services.stripe.secret' => 'sk_test_gsm_galaxy_gold',
            'services.stripe.shipping_id_2' => 'shr_test_express_2',
        ]);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_gsm_12345',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_gsm_12345',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_gsm_12345' => Http::response([
                'id' => 'cs_test_gsm_12345',
                'status' => 'complete',
                'payment_status' => 'paid',
            ], 200),
        ]);

        $user = User::factory()->create(['xp_points' => 650, 'vip_tier' => 'Gold']);
        $nothing = Product::with('firmwareVariants')->where('model_name', 'Nothing Phone (2)')->firstOrFail();
        $globalVariant = $nothing->firmwareVariants->firstWhere('rom_type', 'Global');
        $initialStock = (int) $globalVariant->stock_quantity;

        Cart::create([
            'user_id' => $user->id,
            'product_id' => $nothing->id,
            'firmware_variant_id' => $globalVariant->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->post(route('checkout.process'), [
                'delivery_address' => '88 Montrose Main Road',
                'delivery_city' => 'Chaguanas',
                'contact_phone' => '+1 868-555-0188',
                'shipping_id' => 2,
            ])
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_gsm_12345');

        $order = Order::where('payment_id', 'cs_test_gsm_12345')->firstOrFail();
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('stripe', $order->payment_provider);
        $this->assertSame(2, (int) $order->shipping_id);

        $callback = $this->actingAs($user)
            ->withoutVite()
            ->get(route('checkout.success', 'cs_test_gsm_12345'));

        $callback->assertStatus(200);
        $callback->assertSee($order->order_no);
        $callback->assertSee('PAID');

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame($initialStock - 1, (int) $globalVariant->fresh()->stock_quantity);
        $this->assertDatabaseCount('cart', 0);

        $xpAfterFirstLoad = $user->fresh()->xp_points;
        $this->actingAs($user)->withoutVite()->get(route('checkout.success', 'cs_test_gsm_12345'))->assertStatus(200);
        $this->assertSame($xpAfterFirstLoad, $user->fresh()->xp_points);
        $this->assertSame($initialStock - 1, (int) $globalVariant->fresh()->stock_quantity);
    }

    public function test_other_users_cannot_view_another_customers_receipt_or_order(): void
    {
        $this->seed(DatabaseSeeder::class);

        config(['services.stripe.secret' => 'sk_test_gsm_galaxy_auth']);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_owner_999',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_owner_999',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_owner_999' => Http::response([
                'id' => 'cs_test_owner_999',
                'status' => 'complete',
                'payment_status' => 'paid',
            ], 200),
        ]);

        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $product = Product::with('firmwareVariants')->firstOrFail();
        $variant = $product->firmwareVariants->first();

        Cart::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'firmware_variant_id' => $variant?->id,
            'quantity' => 1,
        ]);

        $this->actingAs($owner)->post(route('checkout.process'), [
            'delivery_address' => '10 Queen Park West',
            'delivery_city' => 'Port of Spain',
            'contact_phone' => '+1 868-555-0100',
            'shipping_id' => 1,
        ]);

        $order = Order::where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($intruder)
            ->get(route('orders.confirmation', $order->id))
            ->assertStatus(403);

        $this->actingAs($intruder)
            ->get(route('orders.show', $order->id))
            ->assertStatus(403);
    }
}
