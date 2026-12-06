<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CompareController extends Controller
{
    public const int MAX_DEVICES = 3;

    public const string SESSION_KEY = 'compare_ids';

    public const int COMPARISON_XP = 30;

    /**
     * Display the side-by-side smartphone comparison page.
     */
    public function index(Request $request): View
    {
        $compareIds = $this->getCompareIds($request);

        $products = collect();
        if ($compareIds !== []) {
            $fetched = Product::with('firmwareVariants')
                ->where('status', 'active')
                ->whereIn('id', $compareIds)
                ->get()
                ->keyBy('id');

            $validIds = [];
            foreach ($compareIds as $id) {
                if ($fetched->has($id)) {
                    $products->push($fetched->get($id));
                    $validIds[] = $id;
                }
            }

            // Clean up any deleted or inactive product IDs still sitting in the session
            if ($validIds !== $compareIds) {
                $request->session()->put(self::SESSION_KEY, $validIds);
                $compareIds = $validIds;
            }
        }

        $xpJustAwarded = 0;
        $user = $request->user();
        if ($products->count() >= 2 && $user instanceof User) {
            if (! $request->session()->get('xp_awarded.comparison_completed', false)) {
                $user->awardXp(
                    self::COMPARISON_XP,
                    'comparison_completed',
                    'Compared smartphones side by side'
                );
                $request->session()->put('xp_awarded.comparison_completed', true);
                $xpJustAwarded = self::COMPARISON_XP;
            }
        }

        $hasTechEnthusiastBadge = $user instanceof User
            && $user->xpLogs()->where('action_type', 'comparison_completed')->exists();

        $best = $this->computeBestAttributes($products);
        $search = trim((string) $request->input('search', ''));

        $suggestedQuery = Product::with('firmwareVariants')
            ->where('status', 'active')
            ->when($compareIds !== [], fn (Builder $query) => $query->whereNotIn('id', $compareIds));

        if ($search !== '') {
            $suggestedQuery->where(function (Builder $query) use ($search): void {
                $query->where('brand_name', 'like', "%{$search}%")
                    ->orWhere('model_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('chipset', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        $suggestedProducts = $suggestedQuery
            ->get()
            ->sortByDesc(fn (Product $product): int => $product->getMatchScore())
            ->take($search !== '' ? 8 : 4)
            ->values();

        return view('compare.index', [
            'products' => $products,
            'best' => $best,
            'maxDevices' => self::MAX_DEVICES,
            'suggestedProducts' => $suggestedProducts,
            'search' => $search,
            'xpJustAwarded' => $xpJustAwarded,
            'hasTechEnthusiastBadge' => $hasTechEnthusiastBadge,
        ]);
    }

    /**
     * Add an active smartphone to the session comparison list (max 3 devices).
     */
    public function add(Request $request, int $id): RedirectResponse
    {
        $product = Product::where('status', 'active')->findOrFail($id);
        $compareIds = $this->getCompareIds($request);
        $label = $product->model_name ?? $product->title;

        // Using alert_success/alert_warning keys so PHPFlasher's SessionMiddleware doesn't consume our Tailwind banners
        if (in_array($product->id, $compareIds, true)) {
            return redirect()->route('compare.index')->with('alert_warning', "{$label} is already in your comparison list.");
        }

        if (count($compareIds) >= self::MAX_DEVICES) {
            return redirect()->route('compare.index')->with('alert_warning', 'You can compare up to 3 smartphones at a time. Remove a device before adding another.');
        }

        $compareIds[] = $product->id;
        $request->session()->put(self::SESSION_KEY, $compareIds);

        return redirect()->route('compare.index')->with('alert_success', "{$label} added to your comparison list (".count($compareIds).'/'.self::MAX_DEVICES.').');
    }

    /**
     * Remove a smartphone from the session comparison list.
     */
    public function remove(Request $request, int $id): RedirectResponse
    {
        $compareIds = $this->getCompareIds($request);
        $updated = array_values(array_filter($compareIds, fn (int $itemId): bool => $itemId !== $id));

        $request->session()->put(self::SESSION_KEY, $updated);

        return redirect()->back()->with('alert_success', 'Device removed from your comparison list.');
    }

    /**
     * Clear all smartphones from the session comparison list.
     */
    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('compare.index')->with('alert_success', 'Comparison list cleared.');
    }

    /**
     * Rank an IP rating for comparison highlighting.
     */
    public static function ipRatingRank(?string $rating): int
    {
        return match (strtoupper(trim((string) $rating))) {
            'IP68' => 4,
            'IP67' => 3,
            'IP65' => 2,
            'IP54' => 1,
            default => 0,
        };
    }

    /**
     * Retrieve normalized integer device IDs stored in session.
     *
     * @return array<int, int>
     */
    protected function getCompareIds(Request $request): array
    {
        $raw = $request->session()->get(self::SESSION_KEY, []);
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $raw)));
    }

    /**
     * Compute the best spec values across compared products for row highlighting.
     *
     * @param  \Illuminate\Support\Collection<int, Product>  $products
     * @return array<string, float|int|null>
     */
    protected function computeBestAttributes(\Illuminate\Support\Collection $products): array
    {
        if ($products->count() < 2) {
            return [
                'match_score' => null,
                'price_ttd' => null,
                'ram_gb' => null,
                'storage_gb' => null,
                'display_refresh_hz' => null,
                'main_camera_mp' => null,
                'ip_rank' => null,
                'battery_mah' => null,
            ];
        }

        return [
            'match_score' => $products->max(fn (Product $product): int => $product->getMatchScore()),
            'price_ttd' => $products->min(fn (Product $product): float => $product->getPrice()),
            'ram_gb' => $products->max(fn (Product $product): int => (int) $product->ram_gb),
            'storage_gb' => $products->max(fn (Product $product): int => (int) $product->storage_gb),
            'display_refresh_hz' => $products->max(fn (Product $product): int => (int) $product->display_refresh_hz),
            'main_camera_mp' => $products->max(fn (Product $product): int => (int) $product->main_camera_mp),
            'ip_rank' => $products->max(fn (Product $product): int => self::ipRatingRank($product->ip_rating)),
            'battery_mah' => $products->max(fn (Product $product): int => (int) $product->battery_mah),
        ];
    }
}
