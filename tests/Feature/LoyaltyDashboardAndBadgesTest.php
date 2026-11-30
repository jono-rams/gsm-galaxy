<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\XpLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoyaltyDashboardAndBadgesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_loyalty_dashboard_or_profile(): void
    {
        $this->get(route('loyalty.dashboard'))->assertRedirect(route('login'));
        $this->get(route('profile.index'))->assertRedirect(route('login'));
    }

    public function test_bronze_member_sees_progress_bar_locked_badges_and_locked_early_access(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create([
            'xp_points' => 100,
            'vip_tier' => 'Bronze',
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('loyalty.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Bronze VIP Tier');
        $response->assertSee('150 XP away from Silver');
        $response->assertSee('Your Badges (0/4 Unlocked)');
        $response->assertSee('Locked (Silver+ VIP)');
        $response->assertSee('Nothing Phone (3) VIP Early-Access');
    }

    public function test_submitting_technical_review_awards_xp_unlocks_badges_and_blocks_duplicate_claims(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create([
            'xp_points' => 200,
            'vip_tier' => 'Bronze',
        ]);

        $xiaomi = Product::where('model_name', 'Xiaomi 13T Pro (512GB)')->firstOrFail();

        $this->actingAs($user)
            ->post(route('loyalty.reviews.store'), [
                'product_id' => $xiaomi->id,
                'rating' => 5,
                'headline' => 'Crisp Leica OIS camera and reliable Band 4 signal',
                'notes' => 'Tested across Port of Spain and Chaguanas with strong AWS Band 4 LTE reception and fast charging.',
            ])
            ->assertRedirect(route('loyalty.dashboard'))
            ->assertSessionHas('alert_success');

        $user->refresh();
        $this->assertSame(275, $user->xp_points);
        $this->assertSame('Silver', $user->vip_tier);
        $this->assertSame(1, XpLog::where('user_id', $user->id)->where('action_type', 'review_submitted')->count());

        $dashboard = $this->actingAs($user)->withoutVite()->get(route('loyalty.dashboard'));
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Silver VIP Tier');
        $dashboard->assertSee('5% Automatic Cart Discount');
        $dashboard->assertSee('Your Badges (2/4 Unlocked)');
        $dashboard->assertSee('View VIP Exclusive');

        $this->actingAs($user)
            ->post(route('loyalty.reviews.store'), [
                'product_id' => $xiaomi->id,
                'rating' => 5,
                'headline' => 'Duplicate attempt for same phone',
                'notes' => 'Attempting to submit another technical review for the exact same smartphone model.',
            ])
            ->assertRedirect(route('loyalty.dashboard'))
            ->assertSessionHas('alert_warning');

        $this->assertSame(275, $user->fresh()->xp_points);
        $this->assertSame(1, XpLog::where('user_id', $user->id)->where('action_type', 'review_submitted')->count());
    }

    public function test_gold_member_with_all_activities_unlocks_all_four_badges_and_profile_alias_works(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create([
            'xp_points' => 650,
            'vip_tier' => 'Gold',
        ]);

        XpLog::create([
            'user_id' => $user->id,
            'action_type' => 'comparison_completed',
            'xp_awarded' => 30,
            'description' => 'Compared smartphones side by side',
        ]);
        XpLog::create([
            'user_id' => $user->id,
            'action_type' => 'wizard_completed',
            'xp_awarded' => 50,
            'description' => 'Completed Guided AI Discovery Wizard',
        ]);
        XpLog::create([
            'user_id' => $user->id,
            'action_type' => 'review_submitted',
            'xp_awarded' => 75,
            'description' => 'Submitted 5/5 technical review for Xiaomi 13T Pro (512GB)',
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('profile.index'));

        $response->assertStatus(200);
        $response->assertSee('Gold VIP Tier');
        $response->assertSee('10% Automatic Cart Discount');
        $response->assertSee('Maximum Tier Reached');
        $response->assertSee('Your Badges (4/4 Unlocked)');
        $response->assertSee('Tech Enthusiast');
        $response->assertSee('ROM Explorer');
        $response->assertSee('Verified Critic');
        $response->assertSee('VIP Member');
    }
}
