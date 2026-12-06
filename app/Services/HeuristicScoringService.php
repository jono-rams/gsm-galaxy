<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Request;

class HeuristicScoringService
{
    public const string TELEMETRY_SESSION_KEY = 'telemetry';

    public const string WIZARD_SESSION_KEY = 'wizard_preferences';

    /**
     * Default baseline weights favoring durability and camera performance.
     *
     * @var array<string, float>
     */
    public const array BASELINE_WEIGHTS = [
        'durability' => 25.0,
        'camera' => 25.0,
        'band4' => 15.0,
        'battery' => 15.0,
        'gaming' => 12.0,
        'value' => 8.0,
    ];

    /**
     * Record session telemetry when a user views a smartphone detail page.
     */
    public function recordProductView(Request $request, Product $product): void
    {
        $telemetry = $this->getTelemetry($request);

        if ($product->display_refresh_hz >= 144 || $product->ram_gb >= 16 || $this->isFlagshipGamingChipset((string) $product->chipset)) {
            $telemetry['gaming_views']++;
        }

        if ($product->has_ois && $product->main_camera_mp >= 50) {
            $telemetry['camera_views']++;
        }

        if (strtoupper((string) $product->ip_rating) === 'IP68') {
            $telemetry['durability_views']++;
        }

        if ($product->battery_mah >= 5200) {
            $telemetry['battery_views']++;
        }

        if ($product->getPrice() <= 3600.0) {
            $telemetry['budget_views']++;
        }

        $request->session()->put(self::TELEMETRY_SESSION_KEY, $telemetry);
    }

    /**
     * Record session telemetry when a user applies store filters.
     */
    public function recordFilterInteraction(Request $request): void
    {
        $telemetry = $this->getTelemetry($request);
        $changed = false;

        if ((int) $request->input('refresh_hz', 0) >= 144 || (int) $request->input('ram_gb', 0) >= 16) {
            $telemetry['gaming_views']++;
            $changed = true;
        }

        if ($request->boolean('has_ois')) {
            $telemetry['camera_views']++;
            $changed = true;
        }

        if (strtoupper((string) $request->input('ip_rating', '')) === 'IP68') {
            $telemetry['durability_views']++;
            $changed = true;
        }

        if ($request->filled('max_price') && is_numeric($request->input('max_price')) && (float) $request->input('max_price') <= 3800.0) {
            $telemetry['budget_views']++;
            $changed = true;
        }

        if ($changed) {
            $request->session()->put(self::TELEMETRY_SESSION_KEY, $telemetry);
        }
    }

    /**
     * Retrieve session telemetry counters.
     *
     * @return array{gaming_views: int, camera_views: int, durability_views: int, battery_views: int, budget_views: int}
     */
    public function getTelemetry(Request $request): array
    {
        $raw = $request->session()->get(self::TELEMETRY_SESSION_KEY, []);
        if (! is_array($raw)) {
            $raw = [];
        }

        return [
            'gaming_views' => (int) ($raw['gaming_views'] ?? 0),
            'camera_views' => (int) ($raw['camera_views'] ?? 0),
            'durability_views' => (int) ($raw['durability_views'] ?? 0),
            'battery_views' => (int) ($raw['battery_views'] ?? 0),
            'budget_views' => (int) ($raw['budget_views'] ?? 0),
        ];
    }

    /**
     * Resolve active normalized weights and scoring context from baseline, telemetry, and wizard preferences.
     *
     * @param  array<string, mixed>|null  $wizardOverrides
     * @return array{weights: array<string, float>, mode: string, mode_label: string, dominant_pillar: string}
     */
    public function resolveContext(?Request $request = null, ?array $wizardOverrides = null): array
    {
        $raw = self::BASELINE_WEIGHTS;
        $mode = 'island_baseline';
        $modeLabel = 'Recommended for Trinidad & Tobago';

        $wizard = $wizardOverrides;
        if ($wizard === null && $request !== null) {
            $storedWizard = $request->session()->get(self::WIZARD_SESSION_KEY);
            if (is_array($storedWizard) && $storedWizard !== []) {
                $wizard = $storedWizard;
            }
        }

        if ($wizard !== null) {
            $raw = $this->applyWizardWeights($raw, $wizard);
            $mode = 'wizard_personalized';
            $modeLabel = 'Personalized from Your Wizard Picks';
        } elseif ($request !== null) {
            $telemetry = $this->getTelemetry($request);
            $totalSignals = array_sum($telemetry);

            if ($totalSignals > 0) {
                // Cap session boosts so browsing a single category doesn't completely override the other specs
                $raw['gaming'] += min(28.0, $telemetry['gaming_views'] * 7.0);
                $raw['camera'] += min(20.0, $telemetry['camera_views'] * 5.0);
                $raw['durability'] += min(20.0, $telemetry['durability_views'] * 5.0);
                $raw['battery'] += min(20.0, $telemetry['battery_views'] * 5.0);
                $raw['value'] += min(20.0, $telemetry['budget_views'] * 5.0);

                $mode = 'telemetry_adapted';
                $topSignal = array_keys($telemetry, max($telemetry), true)[0] ?? 'durability_views';
                $modeLabel = match ($topSignal) {
                    'gaming_views' => 'Tailored to Your Gaming Interests',
                    'camera_views' => 'Tailored to Your Camera Interests',
                    'battery_views' => 'Tailored to Your Battery Interests',
                    'budget_views' => 'Tailored to Your Budget Interests',
                    default => 'Tailored to Your Durability Interests',
                };
            }
        }

        // Normalize weights so they always sum to 1.0 even after telemetry or wizard boosts
        $sum = array_sum($raw);
        $normalized = [];
        foreach ($raw as $key => $value) {
            $normalized[$key] = $sum > 0 ? round($value / $sum, 4) : 0.0;
        }

        $dominantPillar = array_keys($normalized, max($normalized), true)[0] ?? 'durability';

        return [
            'weights' => $normalized,
            'mode' => $mode,
            'mode_label' => $modeLabel,
            'dominant_pillar' => $dominantPillar,
        ];
    }

    /**
     * Calculate a weighted match score (45-99) along with a summary reason and category breakdown.
     *
     * @param  array<string, mixed>|null  $context
     * @return array{score: int, reason: string, mode: string, mode_label: string, breakdown: array<string, int>}
     */
    public function scoreProduct(Product $product, ?array $context = null, ?Request $request = null, ?array $wizardOverrides = null): array
    {
        $resolved = $context ?? $this->resolveContext($request, $wizardOverrides);
        $weights = $resolved['weights'];

        $pillarScores = [
            'durability' => $this->scoreDurability($product),
            'camera' => $this->scoreCamera($product),
            'band4' => $product->supportsBand4() ? 100 : 35,
            'battery' => $this->scoreBattery($product),
            'gaming' => $this->scoreGaming($product),
            'value' => $this->scoreValue($product),
        ];

        // Weighted sum across all 6 hardware categories (each category is scored 0-100)
        $weightedSum = 0.0;
        foreach ($pillarScores as $pillar => $pillarScore) {
            $weightedSum += $pillarScore * ($weights[$pillar] ?? 0.0);
        }

        // Clamp scores to 45-99 so no device looks completely unusable or claims a "perfect" 100%
        $finalScore = max(45, min(99, (int) round($weightedSum)));

        return [
            'score' => $finalScore,
            'reason' => $this->buildReasonTag($product, $pillarScores, $weights),
            'mode' => $resolved['mode'],
            'mode_label' => $resolved['mode_label'],
            'breakdown' => $pillarScores,
        ];
    }

    /**
     * Apply explicit AI Discovery Wizard intent and priority slider overrides.
     *
     * @param  array<string, float>  $base
     * @param  array<string, mixed>  $wizard
     * @return array<string, float>
     */
    protected function applyWizardWeights(array $base, array $wizard): array
    {
        $intent = (string) ($wizard['intent'] ?? 'balanced');
        $intentBoosts = match ($intent) {
            'videography' => ['camera' => 28.0, 'durability' => 10.0, 'battery' => 8.0, 'gaming' => 4.0, 'value' => 4.0, 'band4' => 12.0],
            'gaming' => ['gaming' => 36.0, 'battery' => 14.0, 'durability' => 6.0, 'camera' => 6.0, 'value' => 4.0, 'band4' => 10.0],
            'durability' => ['durability' => 30.0, 'battery' => 26.0, 'band4' => 16.0, 'camera' => 10.0, 'gaming' => 4.0, 'value' => 8.0],
            default => $base,
        };

        $weights = $intentBoosts;
        $weights['camera'] += ((int) ($wizard['priority_camera'] ?? 3)) * 4.5;
        $weights['durability'] += ((int) ($wizard['priority_durability'] ?? 3)) * 4.5;
        $weights['gaming'] += ((int) ($wizard['priority_gaming'] ?? 3)) * 4.5;
        $weights['battery'] += ((int) ($wizard['priority_battery'] ?? 3)) * 4.5;

        if (($wizard['rom_preference'] ?? 'verified_only') === 'verified_only') {
            $weights['band4'] += 10.0;
        }

        return $weights;
    }

    protected function scoreDurability(Product $product): int
    {
        return match (strtoupper(trim((string) $product->ip_rating))) {
            'IP68' => 100,
            'IP67' => 88,
            'IP65' => 76,
            'IP54' => 62,
            default => 45,
        };
    }

    protected function scoreCamera(Product $product): int
    {
        $score = 50;
        if ($product->has_ois) {
            $score += 32;
        }

        if ($product->main_camera_mp >= 50) {
            $score += 18;
        } elseif ($product->main_camera_mp >= 48) {
            $score += 12;
        }

        return min(100, $score);
    }

    protected function scoreBattery(Product $product): int
    {
        $mah = (int) $product->battery_mah;

        if ($mah >= 5400) {
            return 100;
        }

        if ($mah >= 5000) {
            return 88;
        }

        if ($mah >= 4500) {
            return 74;
        }

        return 58;
    }

    protected function scoreGaming(Product $product): int
    {
        $score = 40;
        $hz = (int) $product->display_refresh_hz;

        if ($hz >= 165) {
            $score += 34;
        } elseif ($hz >= 144) {
            $score += 28;
        } elseif ($hz >= 120) {
            $score += 18;
        } else {
            $score += 5;
        }

        if ((int) $product->ram_gb >= 16) {
            $score += 16;
        } elseif ((int) $product->ram_gb >= 12) {
            $score += 10;
        } else {
            $score += 4;
        }

        if ($this->isFlagshipGamingChipset((string) $product->chipset)) {
            $score += 10;
        }

        return min(100, $score);
    }

    protected function scoreValue(Product $product): int
    {
        $price = $product->getPrice();

        if ($price <= 3500.0) {
            return 100;
        }

        if ($price <= 4500.0) {
            return 86;
        }

        if ($price <= 5800.0) {
            return 72;
        }

        return 58;
    }

    protected function isFlagshipGamingChipset(string $chipset): bool
    {
        $normalized = strtolower($chipset);

        return str_contains($normalized, 'snapdragon 8 gen 3')
            || str_contains($normalized, 'snapdragon 8s gen 3')
            || str_contains($normalized, 'dimensity 9300')
            || str_contains($normalized, 'dimensity 9200');
    }

    /**
     * Generate a plain-English reason tag highlighting the top contributing pillars.
     *
     * @param  array<string, int>  $pillarScores
     * @param  array<string, float>  $weights
     */
    protected function buildReasonTag(Product $product, array $pillarScores, array $weights): string
    {
        // Rank categories by actual weighted contribution so the reason text reflects what drove the score
        $contributions = [];
        foreach ($pillarScores as $pillar => $score) {
            $contributions[$pillar] = $score * ($weights[$pillar] ?? 0.0);
        }

        arsort($contributions);
        $topPillars = array_slice(array_keys($contributions), 0, 3);

        $phrases = [];
        foreach ($topPillars as $pillar) {
            $phrase = match ($pillar) {
                'durability' => strtoupper((string) $product->ip_rating).' Water & Dust Resistant',
                'camera' => "{$product->main_camera_mp}MP ".($product->has_ois ? 'OIS Camera' : 'Camera'),
                'gaming' => "{$product->display_refresh_hz}Hz Display & {$product->ram_gb}GB RAM",
                'battery' => "{$product->battery_mah}mAh Endurance",
                'band4' => $product->supportsBand4() ? 'AWS Band 4 Verified' : 'Check Regional Bands',
                'value' => 'TT$'.number_format($product->getPrice(), 0).' Value',
                default => null,
            };

            if ($phrase !== null) {
                $phrases[] = $phrase;
            }
        }

        return implode(' + ', $phrases);
    }
}
