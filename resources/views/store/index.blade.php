@extends('layouts.app')

@section('content')
<div class="bg-brand-light py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Store Header & Sort -->
        <div class="bg-white rounded-lg border border-gray-200 p-5 mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-brand-dark">
                    Verified Regional Devices ({{ $products->count() }})
                </h1>
                <p class="text-sm text-gray-600 mt-1">
                    Sorted dynamically by Smart Match Score ({{ $scoringContext['mode_label'] ?? 'Recommended for Trinidad & Tobago' }}) and local Trinidad &amp; Tobago LTE/5G band verification.
                </p>
                @if (($scoringContext['mode'] ?? 'island_baseline') !== 'island_baseline')
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-purple-50 text-brand-purple border border-purple-200">
                            {{ $scoringContext['mode_label'] }}
                        </span>
                        <form action="{{ route('wizard.reset') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="text-xs font-semibold text-brand-blue hover:text-brand-purple underline">
                                Reset Personalization
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            <form action="{{ route('store.index') }}" method="GET" class="flex items-center gap-2 shrink-0">
                @foreach (request()->except(['sort']) as $key => $value)
                    @if (is_array($value))
                        @foreach ($value as $item)
                            <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="sort" class="text-xs font-medium text-gray-600 whitespace-nowrap">Sort by:</label>
                <select name="sort" id="sort" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                    <option value="match" @selected($sort === 'match')>Highest Match Score</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>Price: Low to High</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Price: High to Low</option>
                    <option value="newest" @selected($sort === 'newest')>Newest Arrivals</option>
                </select>
            </form>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Filter Sidebar -->
            <aside class="lg:col-span-3">
                <form action="{{ route('store.index') }}" method="GET" class="bg-white rounded-lg border border-gray-200 p-5 space-y-4">
                    <input type="hidden" name="sort" value="{{ $sort }}">

                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <h2 class="text-base font-bold text-brand-dark">Filters</h2>
                        <a href="{{ route('store.index') }}" class="text-xs font-semibold text-brand-blue hover:text-brand-purple no-underline">Reset Filters</a>
                    </div>

                    <div>
                        <label for="search" class="block text-xs font-medium text-gray-700 mb-1">Keyword / Chipset</label>
                        <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="e.g. Xiaomi, Leica, Dimensity" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                    </div>

                    <div>
                        <label for="brand" class="block text-xs font-medium text-gray-700 mb-1">Brand</label>
                        <select name="brand" id="brand" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">All Brands</option>
                            @foreach ($brands as $brandName)
                                <option value="{{ $brandName }}" @selected(request('brand') === $brandName)>{{ $brandName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <span class="block text-xs font-medium text-gray-700 mb-1">Price Range (TTD)</span>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="min_price" value="{{ request('min_price') }}" min="0" step="100" placeholder="Min TT$" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple tabular-nums">
                            <input type="number" name="max_price" value="{{ request('max_price') }}" min="0" step="100" placeholder="Max TT$" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple tabular-nums">
                        </div>
                    </div>

                    <div>
                        <label for="ram_gb" class="block text-xs font-medium text-gray-700 mb-1">Minimum RAM</label>
                        <select name="ram_gb" id="ram_gb" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">Any RAM</option>
                            <option value="8" @selected(request('ram_gb') == '8')>8GB+</option>
                            <option value="12" @selected(request('ram_gb') == '12')>12GB+</option>
                            <option value="16" @selected(request('ram_gb') == '16')>16GB</option>
                        </select>
                    </div>

                    <div>
                        <label for="storage_gb" class="block text-xs font-medium text-gray-700 mb-1">Minimum Storage</label>
                        <select name="storage_gb" id="storage_gb" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">Any Storage</option>
                            <option value="128" @selected(request('storage_gb') == '128')>128GB+</option>
                            <option value="256" @selected(request('storage_gb') == '256')>256GB+</option>
                            <option value="512" @selected(request('storage_gb') == '512')>512GB</option>
                        </select>
                    </div>

                    <div>
                        <label for="refresh_hz" class="block text-xs font-medium text-gray-700 mb-1">Refresh Rate</label>
                        <select name="refresh_hz" id="refresh_hz" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">Any Refresh Rate</option>
                            <option value="60" @selected(request('refresh_hz') == '60')>60Hz+</option>
                            <option value="120" @selected(request('refresh_hz') == '120')>120Hz+</option>
                            <option value="144" @selected(request('refresh_hz') == '144')>144Hz+</option>
                            <option value="165" @selected(request('refresh_hz') == '165')>165Hz</option>
                        </select>
                    </div>

                    <div>
                        <label for="ip_rating" class="block text-xs font-medium text-gray-700 mb-1">IP Rating</label>
                        <select name="ip_rating" id="ip_rating" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">Any IP Rating</option>
                            <option value="IP68" @selected(strtoupper((string) request('ip_rating')) === 'IP68')>IP68</option>
                            <option value="IP67" @selected(strtoupper((string) request('ip_rating')) === 'IP67')>IP67</option>
                            <option value="IP65" @selected(strtoupper((string) request('ip_rating')) === 'IP65')>IP65</option>
                            <option value="IP54" @selected(strtoupper((string) request('ip_rating')) === 'IP54')>IP54</option>
                        </select>
                    </div>

                    <div>
                        <label for="rom_type" class="block text-xs font-medium text-gray-700 mb-1">Regional Firmware (ROM)</label>
                        <select name="rom_type" id="rom_type" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">All ROM Variants</option>
                            <option value="Global" @selected(strtoupper((string) request('rom_type')) === 'GLOBAL')>Global ROM</option>
                            <option value="EEA" @selected(strtoupper((string) request('rom_type')) === 'EEA')>EEA (European) ROM</option>
                            <option value="CN" @selected(strtoupper((string) request('rom_type')) === 'CN')>CN (Chinese) ROM</option>
                        </select>
                    </div>

                    <div class="space-y-2 pt-1 border-t border-gray-100">
                        <label class="flex items-center gap-2 text-xs font-medium text-gray-700 cursor-pointer pt-2">
                            <input type="checkbox" name="has_ois" value="1" @checked(request()->boolean('has_ois')) class="rounded border-gray-300 text-brand-purple focus:ring-brand-purple">
                            <span>Camera OIS Stabilization</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs font-medium text-gray-700 cursor-pointer">
                            <input type="checkbox" name="band_4" value="1" @checked(request()->boolean('band_4')) class="rounded border-gray-300 text-brand-purple focus:ring-brand-purple">
                            <span>AWS Band 4 Verified (Digicel/Bmobile)</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition">
                        Apply Filters
                    </button>
                </form>
            </aside>

            <!-- Product Catalogue Grid -->
            <div class="lg:col-span-9">
                @if ($products->isEmpty())
                    <div class="bg-white rounded-lg border border-gray-200 p-12 text-center">
                        <h3 class="text-lg font-bold text-brand-dark">No Matching Smartphones Found</h3>
                        <p class="text-sm text-gray-500 mt-2 max-w-md mx-auto">
                            None of the smartphones in our inventory match your current hardware and TTD price combination.
                        </p>
                        <a href="{{ route('store.index') }}" class="inline-flex items-center mt-5 px-5 py-2.5 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition no-underline">
                            Reset Filters
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        @foreach ($products as $product)
                            @php
                                $cardMatch = $matchMap[$product->id] ?? ['score' => $product->getMatchScore(), 'reason' => $product->getMatchSummary()];
                                $romList = $product->firmwareVariants->pluck('rom_type')->unique()->implode(' / ') ?: 'Global';
                            @endphp
                            <div class="bg-white rounded-lg border border-gray-200 hover:border-gray-300 transition flex flex-col overflow-hidden">
                                <div class="p-4 pb-0 flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-brand-blue">{{ $product->brand_name }}</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-purple-50 text-brand-purple border border-purple-200 shrink-0 tabular-nums">
                                        {{ $cardMatch['score'] }}% Match
                                    </span>
                                </div>

                                <div class="h-44 bg-white flex items-center justify-center p-4">
                                    <img src="{{ $product->getImage() }}" alt="{{ $product->model_name ?? $product->title }}" class="h-36 w-auto object-contain">
                                </div>

                                <div class="p-4 pt-3 border-t border-gray-100 flex-grow flex flex-col justify-between">
                                    <div>
                                        <h2 class="text-base font-bold text-brand-dark">
                                            <a href="{{ route('store.details', $product->id) }}" class="text-brand-dark hover:text-brand-purple no-underline">
                                                {{ $product->model_name ?? $product->title }}
                                            </a>
                                        </h2>

                                        <p class="text-xs text-gray-600 mt-1 line-clamp-2">{{ $product->short_description }}</p>

                                        <p class="mt-2.5 text-xs text-gray-500 tabular-nums leading-relaxed">
                                            {{ $product->ram_gb }}GB/{{ $product->storage_gb }}GB &middot; {{ $product->display_refresh_hz }}Hz &middot; {{ $product->ip_rating }} &middot; {{ $product->main_camera_mp }}MP {{ $product->has_ois ? 'OIS' : '' }} &middot; {{ $product->battery_mah }}mAh
                                        </p>

                                        <p class="mt-1 text-xs text-gray-500">
                                            ROMs: {{ $romList }} &middot; {{ $product->supportsBand4() ? 'Band 4 Ready' : 'Check Bands' }}
                                        </p>
                                    </div>

                                    <div class="mt-4 pt-3 border-t border-gray-100 flex flex-col gap-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <div>
                                                <span class="block text-xs text-gray-500">Starting at</span>
                                                <span class="text-lg font-bold text-brand-dark tabular-nums">TT${{ number_format($product->getPrice(), 2) }}</span>
                                            </div>
                                            <a href="{{ route('store.details', $product->id) }}" class="text-xs font-semibold text-brand-blue hover:text-brand-purple no-underline">
                                                View Specs &rarr;
                                            </a>
                                        </div>

                                        <div class="grid grid-cols-2 gap-2">
                                            <a href="{{ route('cart.addfromstorepage', $product->id) }}" class="text-center py-1.5 px-2.5 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-xs font-semibold transition no-underline">
                                                Add to Cart
                                            </a>

                                            @php
                                                $inCompare = in_array($product->id, (array) session('compare_ids', []), true);
                                            @endphp
                                            @if ($inCompare)
                                                <a href="{{ route('compare.index') }}" class="text-center py-1.5 px-2.5 rounded-lg bg-purple-50 text-brand-purple border border-purple-200 text-xs font-semibold hover:bg-purple-100 transition no-underline">
                                                    In Compare
                                                </a>
                                            @else
                                                <form action="{{ route('compare.add', $product->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="w-full py-1.5 px-2.5 rounded-lg bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300 text-xs font-semibold transition">
                                                        + Compare
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
