<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFirmwareVariantRequest;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Models\FirmwareVariant;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminProductController extends Controller
{
    /**
     * Display the administrator smartphone inventory listing.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $products = Product::with('firmwareVariants')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $q) use ($search): void {
                    $q->where('brand_name', 'like', "%{$search}%")
                        ->orWhere('model_name', 'like', "%{$search}%")
                        ->orWhere('chipset', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->get();

        return view('admin.products.index', compact('products', 'search'));
    }

    /**
     * Show the form to create a new smartphone listing.
     */
    public function create(): View
    {
        return view('admin.products.form', [
            'product' => null,
        ]);
    }

    /**
     * Store a new smartphone listing and create its default Global ROM variant.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $priceTtd = (float) $validated['price_ttd'];
        $stockQty = (int) $validated['stock_quantity'];
        $imageUrl = filled($validated['image_url'] ?? null)
            ? (string) $validated['image_url']
            : '/images/hero_phone.jpg';

        $product = Product::create([
            'brand_name' => $validated['brand_name'],
            'model_name' => $validated['model_name'],
            'title' => $validated['model_name'],
            'chipset' => $validated['chipset'],
            'ram_gb' => (int) $validated['ram_gb'],
            'storage_gb' => (int) $validated['storage_gb'],
            'display_refresh_hz' => (int) $validated['display_refresh_hz'],
            'main_camera_mp' => (int) $validated['main_camera_mp'],
            'has_ois' => $request->boolean('has_ois'),
            'ip_rating' => $validated['ip_rating'],
            'battery_mah' => (int) $validated['battery_mah'],
            'price' => min(99999.99, $priceTtd),
            'price_ttd' => $priceTtd,
            'quantity' => $stockQty,
            'stock_quantity' => $stockQty,
            'classification' => $validated['classification'],
            'status' => $validated['status'],
            'category' => strtolower((string) $validated['brand_name']),
            'short_description' => $validated['short_description'],
            'full_description' => $validated['full_description'],
            'image_path' => '/images/products/',
            'image_name' => 'iphone1-1.jpg',
            'image_url' => $imageUrl,
        ]);

        // Seed a default Global ROM variant right away so the new phone works on the storefront immediately
        FirmwareVariant::create([
            'product_id' => $product->id,
            'item_id' => $product->id,
            'rom_type' => 'Global',
            'supports_band_4' => true,
            'gms_preinstalled' => true,
            'price_ttd' => $priceTtd,
            'stock_quantity' => $stockQty,
            'disclaimer_text' => 'Verified Global ROM with pre-installed Google Mobile Services (GMS) and Digicel/Bmobile AWS Band 4 LTE support.',
        ]);

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('alert_success', "{$product->model_name} created with a default Global ROM variant. You can add EEA or CN variants below.");
    }

    /**
     * Show the form to edit an existing smartphone and manage its regional ROM variants.
     */
    public function edit(Product $product): View
    {
        $product->load('firmwareVariants');

        return view('admin.products.form', [
            'product' => $product,
        ]);
    }

    /**
     * Update an existing smartphone listing.
     */
    public function update(StoreProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $priceTtd = (float) $validated['price_ttd'];
        $stockQty = (int) $validated['stock_quantity'];
        $imageUrl = filled($validated['image_url'] ?? null)
            ? (string) $validated['image_url']
            : ($product->image_url ?: '/images/hero_phone.jpg');

        $product->update([
            'brand_name' => $validated['brand_name'],
            'model_name' => $validated['model_name'],
            'title' => $validated['model_name'],
            'chipset' => $validated['chipset'],
            'ram_gb' => (int) $validated['ram_gb'],
            'storage_gb' => (int) $validated['storage_gb'],
            'display_refresh_hz' => (int) $validated['display_refresh_hz'],
            'main_camera_mp' => (int) $validated['main_camera_mp'],
            'has_ois' => $request->boolean('has_ois'),
            'ip_rating' => $validated['ip_rating'],
            'battery_mah' => (int) $validated['battery_mah'],
            'price' => min(99999.99, $priceTtd),
            'price_ttd' => $priceTtd,
            'quantity' => $stockQty,
            'stock_quantity' => $stockQty,
            'classification' => $validated['classification'],
            'status' => $validated['status'],
            'category' => strtolower((string) $validated['brand_name']),
            'short_description' => $validated['short_description'],
            'full_description' => $validated['full_description'],
            'image_url' => $imageUrl,
        ]);

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('alert_success', "{$product->model_name} updated successfully.");
    }

    /**
     * Delete a smartphone listing from inventory.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->model_name ?? $product->title;
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('alert_success', "{$name} deleted from inventory.");
    }

    /**
     * Add a regional ROM variant (Global, EEA, or CN) to a smartphone.
     */
    public function storeVariant(StoreFirmwareVariantRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();

        FirmwareVariant::create([
            'product_id' => $product->id,
            'item_id' => $product->id,
            'rom_type' => $validated['rom_type'],
            'supports_band_4' => $request->boolean('supports_band_4'),
            'gms_preinstalled' => $request->boolean('gms_preinstalled'),
            'price_ttd' => (float) $validated['price_ttd'],
            'stock_quantity' => (int) $validated['stock_quantity'],
            'disclaimer_text' => $validated['disclaimer_text'],
        ]);

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('alert_success', "{$validated['rom_type']} ROM variant added to {$product->model_name}.");
    }

    /**
     * Remove a regional ROM variant from a smartphone.
     */
    public function destroyVariant(Product $product, FirmwareVariant $variant): RedirectResponse
    {
        if ((int) $variant->product_id !== (int) $product->id) {
            abort(404);
        }

        $romType = $variant->rom_type;
        $variant->delete();

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('alert_success', "{$romType} ROM variant removed.");
    }
}
