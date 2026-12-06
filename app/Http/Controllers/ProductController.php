<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\HeuristicScoringService;
use App\Traits\PhpFlasher;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use PhpFlasher;

    public function __construct(public HeuristicScoringService $scoringService) {}

    /**
     * Display the smartphone catalogue with multi-attribute filtering and sorting.
     */
    public function index(Request $request): View
    {
        $this->scoringService->recordFilterInteraction($request);
        $scoringContext = $this->scoringService->resolveContext($request);

        $query = Product::with('firmwareVariants')->where('status', 'active');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function (Builder $q) use ($search): void {
                $q->where('brand_name', 'like', "%{$search}%")
                    ->orWhere('model_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('chipset', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('brand')) {
            $brand = $request->input('brand');
            if (is_array($brand)) {
                $brandsFilter = array_values(array_filter($brand));
                if ($brandsFilter !== []) {
                    $query->whereIn('brand_name', $brandsFilter);
                }
            } elseif (is_string($brand) && trim($brand) !== '') {
                $query->where('brand_name', trim($brand));
            }
        }

        if ($request->filled('min_price') && is_numeric($request->input('min_price'))) {
            $minPrice = (float) $request->input('min_price');
            if ($minPrice >= 0) {
                $query->where('price_ttd', '>=', $minPrice);
            }
        }

        if ($request->filled('max_price') && is_numeric($request->input('max_price'))) {
            $maxPrice = (float) $request->input('max_price');
            if ($maxPrice > 0) {
                $query->where('price_ttd', '<=', $maxPrice);
            }
        }

        if ($request->filled('ram_gb') && is_numeric($request->input('ram_gb'))) {
            $ramGb = (int) $request->input('ram_gb');
            if (in_array($ramGb, [8, 12, 16], true)) {
                $query->where('ram_gb', '>=', $ramGb);
            }
        }

        if ($request->filled('storage_gb') && is_numeric($request->input('storage_gb'))) {
            $storageGb = (int) $request->input('storage_gb');
            if (in_array($storageGb, [128, 256, 512], true)) {
                $query->where('storage_gb', '>=', $storageGb);
            }
        }

        if ($request->filled('refresh_hz') && is_numeric($request->input('refresh_hz'))) {
            $refreshHz = (int) $request->input('refresh_hz');
            if (in_array($refreshHz, [60, 120, 144, 165], true)) {
                $query->where('display_refresh_hz', '>=', $refreshHz);
            }
        }

        if ($request->filled('ip_rating')) {
            $ipRating = strtoupper(trim((string) $request->input('ip_rating')));
            if (in_array($ipRating, ['IP68', 'IP67', 'IP65', 'IP54'], true)) {
                $query->where('ip_rating', $ipRating);
            }
        }

        if ($request->boolean('has_ois')) {
            $query->where('has_ois', true);
        }

        // Use whereHas on firmwareVariants so filtering by Band 4 or ROM type doesn't duplicate parent product rows
        if ($request->boolean('band_4')) {
            $query->whereHas('firmwareVariants', function (Builder $q): void {
                $q->where('supports_band_4', true);
            });
        }

        if ($request->filled('rom_type')) {
            $romType = strtoupper(trim((string) $request->input('rom_type')));
            if (in_array($romType, ['GLOBAL', 'EEA', 'CN'], true)) {
                $normalizedRom = $romType === 'GLOBAL' ? 'Global' : $romType;
                $query->whereHas('firmwareVariants', function (Builder $q) use ($normalizedRom): void {
                    $q->where('rom_type', $normalizedRom);
                });
            }
        }

        $sort = (string) $request->input('sort', 'match');
        $products = $query->get();

        $matchMap = [];
        foreach ($products as $product) {
            $matchMap[$product->id] = $this->scoringService->scoreProduct($product, $scoringContext);
        }

        $products = match ($sort) {
            'price_asc' => $products->sortBy(fn (Product $product): float => $product->getPrice())->values(),
            'price_desc' => $products->sortByDesc(fn (Product $product): float => $product->getPrice())->values(),
            'newest' => $products->sortByDesc('created_at')->values(),
            default => $products->sortByDesc(fn (Product $product): int => $matchMap[$product->id]['score'])->values(),
        };

        $brands = Product::where('status', 'active')
            ->select('brand_name')
            ->distinct()
            ->orderBy('brand_name')
            ->pluck('brand_name');

        return view('store.index', compact('products', 'brands', 'sort', 'matchMap', 'scoringContext'));
    }
}
