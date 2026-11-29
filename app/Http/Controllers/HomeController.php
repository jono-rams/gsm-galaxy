<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\HeuristicScoringService;
use App\Traits\PhpFlasher;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    use PhpFlasher;

    public function __construct(public HeuristicScoringService $scoringService) {}

    /**
     * Display the GSM Galaxy storefront homepage with top heuristic matches.
     */
    public function index(Request $request): Renderable
    {
        $scoringContext = $this->scoringService->resolveContext($request);
        $rawProducts = Product::with('firmwareVariants')
            ->where('status', 'active')
            ->get();

        $matchMap = [];
        foreach ($rawProducts as $product) {
            $matchMap[$product->id] = $this->scoringService->scoreProduct($product, $scoringContext);
        }

        $products = $rawProducts
            ->sortByDesc(fn (Product $product): int => $matchMap[$product->id]['score'])
            ->values();

        $featuredProducts = $products->where('classification', 'featured')->take(4);
        if ($featuredProducts->count() < 4) {
            $featuredProducts = $products->take(4);
        }

        $heroProduct = $scoringContext['mode'] === 'island_baseline'
            ? ($products->firstWhere('model_name', 'Xiaomi 13T Pro (512GB)') ?? $products->first())
            : $products->first();

        return view('welcome', compact('featuredProducts', 'heroProduct', 'matchMap', 'scoringContext'));
    }
}
