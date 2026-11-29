<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\XpLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartphoneComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_compare_page_renders_empty_state_and_quick_add_suggestions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->withoutVite()->get(route('compare.index'));

        $response->assertStatus(200);
        $response->assertSee('Smartphone Comparison (0/3)');
        $response->assertSee('Your Comparison List Is Empty');
        $response->assertSee('Search &amp; Add Smartphones to Compare', false);
    }

    public function test_user_can_add_up_to_three_devices_and_fourth_or_duplicate_is_blocked(): void
    {
        $this->seed(DatabaseSeeder::class);

        $products = Product::where('status', 'active')->take(4)->get();
        $this->assertCount(4, $products);

        $this->from(route('store.index'))
            ->post(route('compare.add', $products[0]->id))
            ->assertRedirect(route('compare.index'))
            ->assertSessionHas('alert_success');

        $this->from(route('store.index'))
            ->post(route('compare.add', $products[0]->id))
            ->assertRedirect(route('compare.index'))
            ->assertSessionHas('alert_warning');

        $this->from(route('store.index'))
            ->post(route('compare.add', $products[1]->id))
            ->assertRedirect(route('compare.index'))
            ->assertSessionHas('alert_success');

        $this->from(route('store.index'))
            ->post(route('compare.add', $products[2]->id))
            ->assertRedirect(route('compare.index'))
            ->assertSessionHas('alert_success');

        $this->from(route('store.index'))
            ->post(route('compare.add', $products[3]->id))
            ->assertRedirect(route('compare.index'))
            ->assertSessionHas('alert_warning', 'You can compare up to 3 smartphones at a time. Remove a device before adding another.');

        $this->assertSame(
            [$products[0]->id, $products[1]->id, $products[2]->id],
            session('compare_ids')
        );
    }

    public function test_compare_page_displays_side_by_side_specs_and_highlights_winners(): void
    {
        $this->seed(DatabaseSeeder::class);

        $xiaomi = Product::where('model_name', 'Xiaomi 13T Pro (512GB)')->firstOrFail();
        $rog = Product::where('model_name', 'ROG Phone 8 Pro (512GB)')->firstOrFail();
        $xperia = Product::where('model_name', 'Sony Xperia 10 VI')->firstOrFail();

        $response = $this->withoutVite()
            ->withSession(['compare_ids' => [$xiaomi->id, $rog->id, $xperia->id]])
            ->get(route('compare.index'));

        $response->assertStatus(200);
        $response->assertSee('Smartphone Comparison (3/3)');
        $response->assertSee('Xiaomi 13T Pro (512GB)');
        $response->assertSee('ROG Phone 8 Pro (512GB)');
        $response->assertSee('Sony Xperia 10 VI');
        $response->assertSee('165Hz');
        $response->assertSee('5500mAh');
        $response->assertSee('IP68');
        $response->assertSee('AWS Band 4 Verified');
        $response->assertSee('Best Value');
        $response->assertSee('Smoothest');
        $response->assertSee('Island Durable');
        $response->assertSee('Longest Endurance');
    }

    public function test_user_can_remove_single_device_and_clear_comparison_list(): void
    {
        $this->seed(DatabaseSeeder::class);

        $products = Product::where('status', 'active')->take(2)->get();

        $this->withSession(['compare_ids' => [$products[0]->id, $products[1]->id]])
            ->from(route('compare.index'))
            ->delete(route('compare.remove', $products[0]->id))
            ->assertRedirect(route('compare.index'))
            ->assertSessionHas('alert_success');

        $this->assertSame([$products[1]->id], session('compare_ids'));

        $this->post(route('compare.clear'))
            ->assertRedirect(route('compare.index'))
            ->assertSessionHas('alert_success', 'Comparison list cleared.');

        $this->assertNull(session('compare_ids'));
    }

    public function test_authenticated_user_earns_comparison_xp_once_per_session_and_promotes_tier(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create([
            'xp_points' => 230,
            'vip_tier' => 'Bronze',
        ]);

        $products = Product::where('status', 'active')->take(2)->get();

        $firstVisit = $this->actingAs($user)
            ->withoutVite()
            ->withSession(['compare_ids' => [$products[0]->id, $products[1]->id]])
            ->get(route('compare.index'));

        $firstVisit->assertStatus(200);
        $firstVisit->assertSee('+30 XP');
        $firstVisit->assertSee('Tech Enthusiast Milestone Earned!');

        $user->refresh();
        $this->assertSame(260, $user->xp_points);
        $this->assertSame('Silver', $user->vip_tier);
        $this->assertSame(1, XpLog::where('user_id', $user->id)->where('action_type', 'comparison_completed')->count());

        $secondVisit = $this->actingAs($user)
            ->withoutVite()
            ->get(route('compare.index'));

        $secondVisit->assertStatus(200);
        $user->refresh();
        $this->assertSame(260, $user->xp_points);
        $this->assertSame(1, XpLog::where('user_id', $user->id)->where('action_type', 'comparison_completed')->count());
    }

    public function test_compare_page_search_filters_available_handsets_and_excludes_selected(): void
    {
        $this->seed(DatabaseSeeder::class);

        $vivoV30 = Product::where('model_name', 'Vivo V30 Pro 5G')->firstOrFail();

        $searchResponse = $this->withoutVite()
            ->withSession(['compare_ids' => [$vivoV30->id]])
            ->get(route('compare.index', ['search' => 'Vivo']));

        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('Vivo X100 Pro (512GB)');
        $searchResponse->assertDontSee('Sony Xperia 10 VI');

        $emptySearch = $this->withoutVite()
            ->get(route('compare.index', ['search' => 'NonExistentBrand999']));

        $emptySearch->assertStatus(200);
        $emptySearch->assertSee('No available smartphones matched');
        $emptySearch->assertSee('Clear Search');
    }

    public function test_adding_nonexistent_handset_returns_404(): void
    {
        $this->post(route('compare.add', 999999))
            ->assertStatus(404);
    }
}
