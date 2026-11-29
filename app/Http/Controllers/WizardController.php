<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecommendWizardRequest;
use App\Models\Product;
use App\Models\User;
use App\Services\HeuristicScoringService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WizardController extends Controller
{
    public const int WIZARD_XP = 50;

    public function __construct(public HeuristicScoringService $scoringService) {}

    /**
     * Display the interactive Guided AI Discovery Wizard.
     */
    public function index(Request $request): View
    {
        $savedPreferences = $request->session()->get(HeuristicScoringService::WIZARD_SESSION_KEY, [
            'intent' => 'videography',
            'priority_camera' => 5,
            'priority_durability' => 4,
            'priority_gaming' => 3,
            'priority_battery' => 4,
            'require_ois' => true,
            'require_ip68' => false,
            'min_refresh_hz' => 120,
            'min_storage_gb' => 256,
            'max_budget_ttd' => 5500,
            'rom_preference' => 'verified_only',
        ]);

        return view('wizard.index', [
            'preferences' => $savedPreferences,
            'recommendations' => null,
            'usedFallback' => false,
            'xpJustAwarded' => 0,
            'scoringContext' => $this->scoringService->resolveContext($request),
        ]);
    }

    /**
     * Process Guided AI Discovery Wizard responses and return ranked recommendations.
     */
    public function recommend(RecommendWizardRequest $request): View
    {
        $preferences = [
            'intent' => (string) $request->validated('intent'),
            'priority_camera' => (int) $request->validated('priority_camera'),
            'priority_durability' => (int) $request->validated('priority_durability'),
            'priority_gaming' => (int) $request->validated('priority_gaming'),
            'priority_battery' => (int) $request->validated('priority_battery'),
            'require_ois' => $request->boolean('require_ois'),
            'require_ip68' => $request->boolean('require_ip68'),
            'min_refresh_hz' => $request->filled('min_refresh_hz') ? (int) $request->validated('min_refresh_hz') : null,
            'min_storage_gb' => $request->filled('min_storage_gb') ? (int) $request->validated('min_storage_gb') : null,
            'max_budget_ttd' => (float) $request->validated('max_budget_ttd'),
            'rom_preference' => (string) $request->validated('rom_preference'),
        ];

        $request->session()->put(HeuristicScoringService::WIZARD_SESSION_KEY, $preferences);

        $allActive = Product::with('firmwareVariants')
            ->where('status', 'active')
            ->get();

        $filtered = $allActive->filter(function (Product $product) use ($preferences): bool {
            if ($product->getPrice() > $preferences['max_budget_ttd']) {
                return false;
            }

            if ($preferences['require_ois'] && ! $product->has_ois) {
                return false;
            }

            if ($preferences['require_ip68'] && strtoupper((string) $product->ip_rating) !== 'IP68') {
                return false;
            }

            if ($preferences['min_refresh_hz'] !== null && (int) $product->display_refresh_hz < $preferences['min_refresh_hz']) {
                return false;
            }

            if ($preferences['min_storage_gb'] !== null && (int) $product->storage_gb < $preferences['min_storage_gb']) {
                return false;
            }

            if ($preferences['rom_preference'] === 'verified_only' && ! $product->supportsBand4()) {
                return false;
            }

            return true;
        });

        $usedFallback = false;
        if ($filtered->isEmpty()) {
            $filtered = $allActive;
            $usedFallback = true;
        }

        $scoringContext = $this->scoringService->resolveContext($request, $preferences);

        $recommendations = $filtered
            ->map(function (Product $product) use ($scoringContext): array {
                $evaluation = $this->scoringService->scoreProduct($product, $scoringContext);

                return [
                    'product' => $product,
                    'score' => $evaluation['score'],
                    'reason' => $evaluation['reason'],
                    'breakdown' => $evaluation['breakdown'],
                ];
            })
            ->sortByDesc('score')
            ->take(4)
            ->values();

        $xpJustAwarded = 0;
        $user = $request->user();
        if ($user instanceof User && ! $request->session()->get('xp_awarded.wizard_completed', false)) {
            $user->awardXp(
                self::WIZARD_XP,
                'wizard_completed',
                'Completed Guided AI Discovery Wizard'
            );
            $request->session()->put('xp_awarded.wizard_completed', true);
            $xpJustAwarded = self::WIZARD_XP;
        }

        return view('wizard.index', [
            'preferences' => $preferences,
            'recommendations' => $recommendations,
            'usedFallback' => $usedFallback,
            'xpJustAwarded' => $xpJustAwarded,
            'scoringContext' => $scoringContext,
        ]);
    }

    /**
     * Reset session wizard preferences and behavioural telemetry back to Island-Context baseline.
     */
    public function reset(Request $request): RedirectResponse
    {
        $request->session()->forget([
            HeuristicScoringService::WIZARD_SESSION_KEY,
            HeuristicScoringService::TELEMETRY_SESSION_KEY,
        ]);

        return redirect()->back()->with(
            'alert_success',
            'Personalization reset to default Trinidad & Tobago Island-Context baseline weights.'
        );
    }
}
