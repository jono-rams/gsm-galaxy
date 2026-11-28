<?php

namespace App\Http\Controllers;

use App\Models\FirmwareVariant;
use App\Models\Product;
use App\Traits\PhpFlasher;
use Illuminate\Contracts\View\View;

class DetailController extends Controller
{
    use PhpFlasher;

    /**
     * Display the handset technical specifications and dynamic regional ROM selector.
     */
    public function index(int $id): View
    {
        $product = Product::with('firmwareVariants')
            ->where('status', 'active')
            ->findOrFail($id);

        $variants = $product->firmwareVariants->map(function (FirmwareVariant $variant): array {
            return [
                'id' => $variant->id,
                'rom_type' => $variant->rom_type,
                'supports_band_4' => (bool) $variant->supports_band_4,
                'gms_preinstalled' => (bool) $variant->gms_preinstalled,
                'price_ttd' => (float) $variant->price_ttd,
                'stock_quantity' => (int) $variant->stock_quantity,
                'disclaimer_text' => (string) $variant->disclaimer_text,
            ];
        })->values();

        if ($variants->isEmpty()) {
            $variants = collect([
                [
                    'id' => null,
                    'rom_type' => 'Global',
                    'supports_band_4' => true,
                    'gms_preinstalled' => true,
                    'price_ttd' => $product->getPrice(),
                    'stock_quantity' => (int) ($product->stock_quantity ?: $product->quantity),
                    'disclaimer_text' => 'Verified Global ROM with native Google Mobile Services (GMS) and Digicel/Bmobile AWS Band 4 LTE compatibility.',
                ],
            ]);
        }

        $relatedProducts = Product::with('firmwareVariants')
            ->where('status', 'active')
            ->where('id', '!=', $product->id)
            ->take(3)
            ->get();

        return view('store.details', compact('product', 'variants', 'relatedProducts'));
    }
}
