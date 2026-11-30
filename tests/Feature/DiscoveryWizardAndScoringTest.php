<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\XpLog;
use App\Services\HeuristicScoringService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscoveryWizardAndScoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_island_context_baseline_scores_ip68_ois_band4_handsets_higher(): void
    {
        $this->seed(DatabaseSeeder::class);

        $service = app(HeuristicScoringService::class);
        $xiaomi = Product::with('firmwareVariants')->where('model_name', 'Xiaomi 13T Pro (512GB)')->firstOrFail();
        $nothing2a = Product::with('firmwareVariants')->where('model_name', 'Nothing Phone (2a) Special Edition')->firstOrFail();

        $xiaomiEval = $service->scoreProduct($xiaomi);
        $nothingEval = $service->scoreProduct($nothing2a);

        $this->assertSame('island_baseline', $xiaomiEval['mode']);
        $this->assertGreaterThan($nothingEval['score'], $xiaomiEval['score']);
        $this->assertGreaterThanOrEqual(45, $xiaomiEval['score']);
        $this->assertLessThanOrEqual(99, $xiaomiEval['score']);
        $this->assertStringContainsString('IP68', $xiaomiEval['reason']);
    }

    public function test_behavioural_telemetry_adapts_scores_after_viewing_gaming_handsets(): void
    {
        $this->seed(DatabaseSeeder::class);

        $rog = Product::with('firmwareVariants')->where('model_name', 'ROG Phone 8 Pro (512GB)')->firstOrFail();
        $service = app(HeuristicScoringService::class);
        $baselineScore = $service->scoreProduct($rog)['score'];

        $this->withoutVite()->get(route('store.details', $rog->id))->assertStatus(200);
        $this->withoutVite()->get(route('store.details', $rog->id))->assertStatus(200);
        $this->withoutVite()->get(route('store.index', ['refresh_hz' => '144']))->assertStatus(200);

        $telemetry = session(HeuristicScoringService::TELEMETRY_SESSION_KEY);
        $this->assertIsArray($telemetry);
        $this->assertGreaterThanOrEqual(3, $telemetry['gaming_views']);

        $storePage = $this->withoutVite()->get(route('store.index'));
        $storePage->assertStatus(200);
        $storePage->assertSee('Tailored to Your Gaming Interests');

        $adaptedContext = $service->resolveContext(request());
        $this->assertSame('telemetry_adapted', $adaptedContext['mode']);
        $adaptedScore = $service->scoreProduct($rog, $adaptedContext)['score'];
        $this->assertGreaterThanOrEqual($baselineScore, $adaptedScore);
    }

    public function test_guided_discovery_wizard_ranks_handsets_and_awards_xp_once_per_session(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create([
            'xp_points' => 210,
            'vip_tier' => 'Bronze',
        ]);

        $this->actingAs($user)
            ->withoutVite()
            ->get(route('wizard.index'))
            ->assertStatus(200)
            ->assertSee('Guided AI Discovery Wizard');

        $payload = [
            'intent' => 'gaming',
            'priority_camera' => 3,
            'priority_durability' => 4,
            'priority_gaming' => 5,
            'priority_battery' => 4,
            'require_ois' => 1,
            'require_ip68' => 1,
            'min_refresh_hz' => 144,
            'min_storage_gb' => 512,
            'max_budget_ttd' => 7000,
            'rom_preference' => 'verified_only',
        ];

        $firstPost = $this->actingAs($user)->post(route('wizard.recommend'), $payload);
        $firstPost->assertRedirect(route('wizard.results'));

        $firstRun = $this->actingAs($user)
            ->withoutVite()
            ->get(route('wizard.results'));

        $firstRun->assertStatus(200);
        $firstRun->assertSee('Top Picks for You');
        $firstRun->assertSee('Why It Matches You');
        $firstRun->assertSee('ROG Phone 8 Pro (512GB)');
        $firstRun->assertSee('Xiaomi 13T Pro (512GB)');
        $firstRun->assertSee('+50 XP');
        $firstRun->assertSee('Retake Wizard / Adjust Preferences');
        $firstRun->assertDontSee('Generate My Top Picks');

        $user->refresh();
        $this->assertSame(260, $user->xp_points);
        $this->assertSame('Silver', $user->vip_tier);
        $this->assertSame(1, XpLog::where('user_id', $user->id)->where('action_type', 'wizard_completed')->count());

        $secondPost = $this->actingAs($user)->post(route('wizard.recommend'), $payload);
        $secondPost->assertRedirect(route('wizard.results'));

        $user->refresh();
        $this->assertSame(260, $user->xp_points);
        $this->assertSame(1, XpLog::where('user_id', $user->id)->where('action_type', 'wizard_completed')->count());
    }

    public function test_wizard_falls_back_gracefully_and_reset_clears_personalization(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post(route('wizard.recommend'), [
            'intent' => 'durability',
            'priority_camera' => 2,
            'priority_durability' => 5,
            'priority_gaming' => 1,
            'priority_battery' => 5,
            'require_ip68' => 1,
            'max_budget_ttd' => 2200,
            'rom_preference' => 'verified_only',
        ])->assertRedirect(route('wizard.results'));

        $fallbackResponse = $this->withoutVite()->get(route('wizard.results'));

        $fallbackResponse->assertStatus(200);
        $fallbackResponse->assertSee('Showing the closest high-scoring alternatives');
        $fallbackResponse->assertSee('Top Picks for You');
        $fallbackResponse->assertDontSee('Generate My Top Picks');

        $this->assertNotNull(session(HeuristicScoringService::WIZARD_SESSION_KEY));

        $this->from(route('wizard.results'))
            ->post(route('wizard.reset'))
            ->assertRedirect(route('wizard.index'))
            ->assertSessionHas('alert_success');

        $this->assertNull(session(HeuristicScoringService::WIZARD_SESSION_KEY));
        $this->assertNull(session(HeuristicScoringService::TELEMETRY_SESSION_KEY));
    }
}
