@extends('layouts.app')

@section('content')
<div class="bg-brand-light py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-dark">Smartphone Inventory ({{ $products->count() }})</h1>
                <p class="text-sm text-gray-500 mt-1">Create, update, or remove smartphone listings and their regional ROM variants.</p>
            </div>
            <a href="{{ route('admin.products.create') }}" class="px-5 py-2.5 rounded-lg bg-brand-purple hover:bg-brand-blue text-white text-sm font-semibold transition no-underline shadow-sm">
                + Add New Smartphone
            </a>
        </div>

        @include('admin.partials.nav')

        <!-- Search Bar -->
        <form action="{{ route('admin.products.index') }}" method="GET" class="mb-6 flex flex-col sm:flex-row gap-3">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Search by brand, model, or chipset..."
                class="flex-1 rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple"
            >
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-brand-blue hover:bg-brand-purple text-white text-sm font-semibold transition">
                Search
            </button>
            @if ($search !== '')
                <a href="{{ route('admin.products.index') }}" class="px-4 py-2.5 rounded-lg bg-white border border-gray-300 text-gray-700 text-sm font-semibold text-center no-underline">
                    Clear
                </a>
            @endif
        </form>

        <!-- Inventory Table -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-gray-50 border-b border-gray-200 text-xs text-gray-500">
                        <tr>
                            <th class="p-4">Smartphone</th>
                            <th class="p-4">Specs</th>
                            <th class="p-4">ROM Variants</th>
                            <th class="p-4 text-right">Price (TTD)</th>
                            <th class="p-4 text-center">Stock</th>
                            <th class="p-4 text-center">Status</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($products as $product)
                            <tr>
                                <td class="p-4">
                                    <p class="font-bold text-brand-dark">{{ $product->model_name ?? $product->title }}</p>
                                    <p class="text-xs text-gray-500">{{ $product->brand_name }} &bull; {{ $product->chipset }}</p>
                                </td>
                                <td class="p-4 text-xs text-gray-600">
                                    {{ $product->ram_gb }}GB/{{ $product->storage_gb }}GB &middot; {{ $product->display_refresh_hz }}Hz &middot; {{ $product->ip_rating }} &middot; {{ $product->main_camera_mp }}MP {{ $product->has_ois ? 'OIS' : '' }}
                                </td>
                                <td class="p-4">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($product->firmwareVariants as $variant)
                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $variant->isChineseRom() ? 'bg-amber-100 text-amber-800' : 'bg-blue-50 text-brand-blue' }}">
                                                {{ $variant->rom_type }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-gray-400">None</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="p-4 text-right font-bold text-brand-dark">TT${{ number_format($product->getPrice(), 2) }}</td>
                                <td class="p-4 text-center font-semibold text-gray-700">{{ $product->stock_quantity }}</td>
                                <td class="p-4 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $product->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600' }}">
                                        {{ ucfirst($product->status) }}
                                    </span>
                                </td>
                                <td class="p-4 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('admin.products.edit', $product->id) }}" class="px-3 py-1.5 rounded-lg bg-brand-light hover:bg-brand-purple hover:text-white text-brand-dark text-xs font-semibold transition no-underline">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.products.destroy', $product->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this smartphone from inventory?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold transition">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-8 text-center text-gray-500">No smartphones found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
