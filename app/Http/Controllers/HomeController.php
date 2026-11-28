<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Traits\PhpFlasher;
use Illuminate\Contracts\Support\Renderable;

class HomeController extends Controller
{
    use PhpFlasher;

    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        // $this->middleware('auth');
    }

    /**
     * Display the GSM Galaxy storefront homepage with top heuristic matches.
     */
    public function index(): Renderable
    {
        $products = Product::with('firmwareVariants')
            ->where('status', 'active')
            ->get()
            ->sortByDesc(fn (Product $product): int => $product->getMatchScore())
            ->values();

        $featuredProducts = $products->where('classification', 'featured')->take(4);
        if ($featuredProducts->count() < 4) {
            $featuredProducts = $products->take(4);
        }

        $heroProduct = $products->firstWhere('model_name', 'Xiaomi 13T Pro (512GB)') ?? $products->first();

        return view('welcome', compact('featuredProducts', 'heroProduct'));
    }
}
