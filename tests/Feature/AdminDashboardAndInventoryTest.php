<?php

namespace Tests\Feature;

use App\Models\FirmwareVariant;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardAndInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_regular_users_cannot_access_admin_routes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.products.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.products.create'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.orders.index'))->assertStatus(403);
    }

    public function test_admin_can_view_dashboard_metrics(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::factory()->create(['role' => 'admin', 'vip_tier' => 'Gold', 'xp_points' => 700]);

        $response = $this->actingAs($admin)
            ->withoutVite()
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Admin Dashboard');
        $response->assertSee('Total Smartphones');
        $response->assertSee('Total Orders');
        $response->assertSee('Active VIP Users');
        $response->assertSee('Paid Revenue (TTD)');
    }

    public function test_admin_can_create_edit_add_variants_and_delete_smartphones(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::factory()->create(['role' => 'admin']);

        $createPayload = [
            'brand_name' => 'Xiaomi',
            'model_name' => 'Xiaomi 14T Pro (512GB)',
            'chipset' => 'MediaTek Dimensity 9300+',
            'ram_gb' => 12,
            'storage_gb' => 512,
            'display_refresh_hz' => 144,
            'main_camera_mp' => 50,
            'has_ois' => 1,
            'ip_rating' => 'IP68',
            'battery_mah' => 5000,
            'price_ttd' => 4850.00,
            'stock_quantity' => 9,
            'classification' => 'featured',
            'status' => 'active',
            'short_description' => 'Leica 50MP OIS camera with 144Hz AMOLED display and IP68 protection.',
            'full_description' => 'Xiaomi 14T Pro combines a 50MP Leica OIS main lens, Dimensity 9300+, 144Hz display, and 5000mAh battery.',
            'image_url' => '/images/hero_phone.jpg',
        ];

        $this->actingAs($admin)
            ->post(route('admin.products.store'), $createPayload)
            ->assertRedirect();

        $product = Product::where('model_name', 'Xiaomi 14T Pro (512GB)')->firstOrFail();
        $this->assertSame('Xiaomi', $product->brand_name);
        $this->assertSame(1, $product->firmwareVariants()->count());
        $this->assertDatabaseHas('firmware_variants', [
            'product_id' => $product->id,
            'rom_type' => 'Global',
            'supports_band_4' => true,
        ]);

        $updatePayload = array_merge($createPayload, [
            'price_ttd' => 4750.00,
            'stock_quantity' => 14,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product->id), $updatePayload)
            ->assertRedirect(route('admin.products.edit', $product->id))
            ->assertSessionHas('alert_success');

        $this->assertEquals(4750.00, (float) $product->fresh()->price_ttd);
        $this->assertSame(14, (int) $product->fresh()->stock_quantity);

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product->id), [
                'rom_type' => 'CN',
                'supports_band_4' => 0,
                'gms_preinstalled' => 0,
                'price_ttd' => 4250.00,
                'stock_quantity' => 3,
                'disclaimer_text' => 'Chinese ROM variant without AWS Band 4 or pre-installed Google Play Services.',
            ])
            ->assertRedirect(route('admin.products.edit', $product->id))
            ->assertSessionHas('alert_success');

        $cnVariant = FirmwareVariant::where('product_id', $product->id)->where('rom_type', 'CN')->firstOrFail();
        $this->assertFalse($cnVariant->supports_band_4);

        $this->actingAs($admin)
            ->delete(route('admin.products.variants.destroy', [$product->id, $cnVariant->id]))
            ->assertRedirect(route('admin.products.edit', $product->id))
            ->assertSessionHas('alert_success');

        $this->assertDatabaseMissing('firmware_variants', ['id' => $cnVariant->id]);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product->id))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('alert_success');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_admin_can_update_customer_order_status_and_customer_sees_update(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_no' => 'GSM-20261202-TEST',
            'order_number' => 'GSM-20261202-TEST',
            'subtotal' => 4650.00,
            'subtotal_ttd' => 4650.00,
            'discount_ttd' => 0.00,
            'total' => 4660.00,
            'total_ttd' => 4660.00,
            'xp_earned' => 400,
            'payment_provider' => 'sandbox',
            'payment_id' => 'SBX-TEST1234',
            'shipping_id' => 1,
            'payment_status' => 'paid',
            'order_status' => 'Processing',
            'delivery_address' => '12 Frederick Street',
            'delivery_city' => 'Port of Spain',
            'contact_phone' => '+1 868-555-0123',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.orders.index'))
            ->patch(route('admin.orders.status', $order->id), [
                'order_status' => 'Dispatched',
            ])
            ->assertRedirect(route('admin.orders.index'))
            ->assertSessionHas('alert_success');

        $this->assertSame('Dispatched', $order->fresh()->order_status);

        $this->actingAs($admin)
            ->from(route('admin.orders.index'))
            ->patch(route('admin.orders.status', $order->id), [
                'order_status' => 'Delivered',
            ])
            ->assertRedirect(route('admin.orders.index'))
            ->assertSessionHas('alert_success');

        $this->assertSame('Delivered', $order->fresh()->order_status);

        $customerOrders = $this->actingAs($customer)->withoutVite()->get(route('orders.index'));
        $customerOrders->assertStatus(200);
        $customerOrders->assertSee('GSM-20261202-TEST');
        $customerOrders->assertSee('Delivered');
    }
}
