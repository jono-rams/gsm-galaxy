@extends('layouts.app')

@section('content')
@php
    $isEdit = $product !== null;
@endphp

<div class="bg-brand-light py-10">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-dark">
                    {{ $isEdit ? 'Edit '.$product->model_name : 'Add New Smartphone' }}
                </h1>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $isEdit ? 'Update hardware specs, TTD pricing, stock, and regional ROM variants.' : 'Enter smartphone hardware specs and pricing to publish to the store.' }}
                </p>
            </div>
            <a href="{{ route('admin.products.index') }}" class="text-sm font-semibold text-brand-blue hover:text-brand-purple no-underline">
                &larr; Back to Inventory
            </a>
        </div>

        @include('admin.partials.nav')

        @if ($errors->any())
            <div class="mb-6 bg-red-50 border border-red-300 text-red-800 rounded-xl p-4 text-sm">
                <p class="font-bold mb-1">Please fix the following errors:</p>
                <ul class="list-disc pl-5 text-xs space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Product Form -->
        <form
            action="{{ $isEdit ? route('admin.products.update', $product->id) : route('admin.products.store') }}"
            method="POST"
            class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 sm:p-8 space-y-6 mb-8"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="brand_name" class="block text-xs font-semibold text-gray-700 mb-1">Brand</label>
                    <input type="text" name="brand_name" id="brand_name" value="{{ old('brand_name', $product?->brand_name) }}" required placeholder="e.g. Xiaomi" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                </div>

                <div>
                    <label for="model_name" class="block text-xs font-semibold text-gray-700 mb-1">Model Name</label>
                    <input type="text" name="model_name" id="model_name" value="{{ old('model_name', $product?->model_name) }}" required placeholder="e.g. Xiaomi 14T Pro (512GB)" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                </div>

                <div>
                    <label for="chipset" class="block text-xs font-semibold text-gray-700 mb-1">Processor / Chipset</label>
                    <input type="text" name="chipset" id="chipset" value="{{ old('chipset', $product?->chipset) }}" required placeholder="e.g. MediaTek Dimensity 9300+" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                </div>

                <div>
                    <label for="image_url" class="block text-xs font-semibold text-gray-700 mb-1">Image Path / URL</label>
                    <input type="text" name="image_url" id="image_url" value="{{ old('image_url', $product?->image_url ?? '/images/hero_phone.jpg') }}" placeholder="/images/hero_phone.jpg" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div>
                    <label for="ram_gb" class="block text-xs font-semibold text-gray-700 mb-1">RAM (GB)</label>
                    <input type="number" name="ram_gb" id="ram_gb" value="{{ old('ram_gb', $product?->ram_gb ?? 12) }}" min="4" max="32" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                </div>

                <div>
                    <label for="storage_gb" class="block text-xs font-semibold text-gray-700 mb-1">Storage (GB)</label>
                    <input type="number" name="storage_gb" id="storage_gb" value="{{ old('storage_gb', $product?->storage_gb ?? 256) }}" min="64" max="2048" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                </div>

                <div>
                    <label for="display_refresh_hz" class="block text-xs font-semibold text-gray-700 mb-1">Refresh Rate</label>
                    <select name="display_refresh_hz" id="display_refresh_hz" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                        @foreach ([60, 90, 120, 144, 165] as $hz)
                            <option value="{{ $hz }}" @selected((int) old('display_refresh_hz', $product?->display_refresh_hz ?? 120) === $hz)>{{ $hz }}Hz</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ip_rating" class="block text-xs font-semibold text-gray-700 mb-1">IP Rating</label>
                    <select name="ip_rating" id="ip_rating" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                        @foreach (['IP68', 'IP67', 'IP65', 'IP54', 'None'] as $ip)
                            <option value="{{ $ip }}" @selected(old('ip_rating', $product?->ip_rating ?? 'IP68') === $ip)>{{ $ip }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="main_camera_mp" class="block text-xs font-semibold text-gray-700 mb-1">Main Camera (MP)</label>
                    <input type="number" name="main_camera_mp" id="main_camera_mp" value="{{ old('main_camera_mp', $product?->main_camera_mp ?? 50) }}" min="8" max="250" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                </div>

                <div>
                    <label for="battery_mah" class="block text-xs font-semibold text-gray-700 mb-1">Battery (mAh)</label>
                    <input type="number" name="battery_mah" id="battery_mah" value="{{ old('battery_mah', $product?->battery_mah ?? 5000) }}" min="2000" max="10000" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                </div>

                <div>
                    <label for="price_ttd" class="block text-xs font-semibold text-gray-700 mb-1">Price (TTD)</label>
                    <input type="number" name="price_ttd" id="price_ttd" value="{{ old('price_ttd', $product?->price_ttd ?? 4500) }}" min="500" step="0.01" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                </div>

                <div>
                    <label for="stock_quantity" class="block text-xs font-semibold text-gray-700 mb-1">Stock Quantity</label>
                    <input type="number" name="stock_quantity" id="stock_quantity" value="{{ old('stock_quantity', $product?->stock_quantity ?? 10) }}" min="0" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
                <div>
                    <label for="classification" class="block text-xs font-semibold text-gray-700 mb-1">Listing Type</label>
                    <select name="classification" id="classification" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                        @foreach (['default' => 'Standard', 'featured' => 'Featured', 'exclusive' => 'VIP Exclusive', 'upcoming' => 'VIP Early-Access'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('classification', $product?->classification ?? 'default') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-xs font-semibold text-gray-700 mb-1">Status</label>
                    <select name="status" id="status" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                        <option value="active" @selected(old('status', $product?->status ?? 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $product?->status ?? 'active') === 'inactive')>Inactive</option>
                    </select>
                </div>

                <label class="flex items-center gap-2 pt-5 text-sm font-semibold text-gray-700 cursor-pointer">
                    <input type="checkbox" name="has_ois" value="1" @checked(old('has_ois', $product?->has_ois ?? true)) class="rounded border-gray-300 text-brand-purple focus:ring-brand-purple">
                    <span>Optical Image Stabilization (OIS)</span>
                </label>
            </div>

            <div>
                <label for="short_description" class="block text-xs font-semibold text-gray-700 mb-1">Short Summary</label>
                <textarea name="short_description" id="short_description" rows="2" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">{{ old('short_description', $product?->short_description) }}</textarea>
            </div>

            <div>
                <label for="full_description" class="block text-xs font-semibold text-gray-700 mb-1">Full Description</label>
                <textarea name="full_description" id="full_description" rows="4" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">{{ old('full_description', $product?->full_description) }}</textarea>
            </div>

            <div class="pt-2 flex justify-end gap-3">
                <a href="{{ route('admin.products.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-300 text-gray-700 text-sm font-semibold no-underline">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-lg bg-brand-purple hover:bg-brand-blue text-white text-sm font-semibold transition shadow-sm">
                    {{ $isEdit ? 'Save Changes' : 'Create Smartphone' }}
                </button>
            </div>
        </form>

        <!-- Regional ROM Variants Management (Edit Mode) -->
        @if ($isEdit)
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 sm:p-8 space-y-6">
                <div>
                    <h2 class="text-lg font-extrabold text-brand-dark">Regional ROM Variants ({{ $product->firmwareVariants->count() }})</h2>
                    <p class="text-xs text-gray-500 mt-1">Manage Global, EEA, and CN firmware pricing, stock, GMS, and Digicel/Bmobile AWS Band 4 compatibility.</p>
                </div>

                @if ($product->firmwareVariants->isNotEmpty())
                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-gray-50 border-b border-gray-200 text-gray-500">
                                <tr>
                                    <th class="p-3">ROM</th>
                                    <th class="p-3">Band 4</th>
                                    <th class="p-3">GMS</th>
                                    <th class="p-3 text-right">Price (TTD)</th>
                                    <th class="p-3 text-center">Stock</th>
                                    <th class="p-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($product->firmwareVariants as $variant)
                                    <tr>
                                        <td class="p-3 font-bold text-brand-dark">{{ $variant->rom_type }} ROM</td>
                                        <td class="p-3">{{ $variant->supports_band_4 ? 'Yes' : 'No' }}</td>
                                        <td class="p-3">{{ $variant->gms_preinstalled ? 'Yes' : 'No' }}</td>
                                        <td class="p-3 text-right font-semibold">TT${{ number_format((float) $variant->price_ttd, 2) }}</td>
                                        <td class="p-3 text-center">{{ $variant->stock_quantity }}</td>
                                        <td class="p-3 text-right">
                                            <form action="{{ route('admin.products.variants.destroy', [$product->id, $variant->id]) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-800 font-semibold">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <form action="{{ route('admin.products.variants.store', $product->id) }}" method="POST" class="p-4 rounded-lg bg-gray-50 border border-gray-200 space-y-4">
                    @csrf
                    <h3 class="text-sm font-bold text-brand-dark">Add Regional ROM Variant</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="rom_type" class="block text-xs font-semibold text-gray-700 mb-1">ROM Region</label>
                            <select name="rom_type" id="rom_type" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                                <option value="Global">Global</option>
                                <option value="EEA">EEA</option>
                                <option value="CN">CN (Chinese)</option>
                            </select>
                        </div>

                        <div>
                            <label for="variant_price_ttd" class="block text-xs font-semibold text-gray-700 mb-1">Variant Price (TTD)</label>
                            <input type="number" name="price_ttd" id="variant_price_ttd" value="{{ $product->price_ttd }}" min="500" step="0.01" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                        </div>

                        <div>
                            <label for="variant_stock_quantity" class="block text-xs font-semibold text-gray-700 mb-1">Variant Stock</label>
                            <input type="number" name="stock_quantity" id="variant_stock_quantity" value="5" min="0" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-6 text-xs font-semibold text-gray-700">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="supports_band_4" value="1" checked class="rounded border-gray-300 text-brand-purple focus:ring-brand-purple">
                            <span>Supports AWS Band 4 (Digicel/Bmobile)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="gms_preinstalled" value="1" checked class="rounded border-gray-300 text-brand-purple focus:ring-brand-purple">
                            <span>Google Mobile Services (GMS) Pre-installed</span>
                        </label>
                    </div>

                    <div>
                        <label for="disclaimer_text" class="block text-xs font-semibold text-gray-700 mb-1">Compatibility / Disclaimer Note</label>
                        <input type="text" name="disclaimer_text" id="disclaimer_text" required placeholder="e.g. Verified Global ROM with AWS Band 4 and pre-installed Google Play Services." class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-5 py-2 rounded-lg bg-brand-blue hover:bg-brand-purple text-white text-xs font-semibold transition">
                            + Add ROM Variant
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
