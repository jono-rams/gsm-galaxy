<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\User;
use App\Services\HeuristicScoringService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoyaltyAndScoringUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_vip_tier_resolution_respects_exact_xp_boundaries(): void
    {
        $this->assertSame('Bronze', User::resolveVipTier(0));
        $this->assertSame('Bronze', User::resolveVipTier(249));
        $this->assertSame('Silver', User::resolveVipTier(250));
        $this->assertSame('Silver', User::resolveVipTier(599));
        $this->assertSame('Gold', User::resolveVipTier(600));
        $this->assertSame('Gold', User::resolveVipTier(1500));
    }

    public function test_vip_discount_percentages_match_tier_rules(): void
    {
        $bronze = new User(['vip_tier' => 'Bronze']);
        $silver = new User(['vip_tier' => 'Silver']);
        $gold = new User(['vip_tier' => 'Gold']);

        $this->assertSame(0, $bronze->getVipDiscountPercentage());
        $this->assertSame(5, $silver->getVipDiscountPercentage());
        $this->assertSame(10, $gold->getVipDiscountPercentage());
    }

    public function test_scoring_engine_evaluates_entire_catalogue_deterministically_within_latency_budget(): void
    {
        $this->seed(DatabaseSeeder::class);

        $service = app(HeuristicScoringService::class);
        $products = Product::with('firmwareVariants')->where('status', 'active')->get();
        $this->assertGreaterThanOrEqual(10, $products->count());

        $startMs = microtime(true) * 1000;
        $context = $service->resolveContext();

        foreach ($products as $product) {
            $first = $service->scoreProduct($product, $context);
            $second = $service->scoreProduct($product, $context);

            $this->assertSame($first['score'], $second['score']);
            $this->assertGreaterThanOrEqual(45, $first['score']);
            $this->assertLessThanOrEqual(99, $first['score']);
            $this->assertNotEmpty($first['reason']);
        }

        $elapsedMs = (microtime(true) * 1000) - $startMs;
        $this->assertLessThan(2500.0, $elapsedMs);
    }
}
