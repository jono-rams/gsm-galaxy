@extends('layouts.app')

@section('content')
<div class="bg-brand-light py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Store Header & Sort -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-brand-purple">Smartphone Catalogue</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-dark mt-1">
                    Verified Regional Devices ({{ $products->count() }})
                </h1>
                <p class="text-sm text-gray-500 mt-1">
                    Sorted dynamically by Smart Match Score ({{ $scoringContext['mode_label'] ?? 'Recommended for Trinidad & Tobago' }}) and local Trinidad &amp; Tobago LTE/5G band verification.
                </p>
                @if (($scoringContext['mode'] ?? 'island_baseline') !== 'island_baseline')
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-purple-100 text-brand-purple">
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

            <form action="{{ route('store.index') }}" method="GET" class="flex items-center gap-2">
                @foreach (request()->except(['sort']) as $key => $value)
                    @if (is_array($value))
                        @foreach ($value as $item)
                            <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="sort" class="text-xs font-semibold uppercase tracking-wider text-gray-600 whitespace-nowrap">Sort by:</label>
                <select name="sort" id="sort" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                    <option value="match" @selected($sort === 'match')>Highest Match Score</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>Price: Low to High</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Price: High to Low</option>
                    <option value="newest" @selected($sort === 'newest')>Newest Arrivals</option>
                </select>
            </form>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Filter Sidebar -->
            <aside class="lg:col-span-3">
                <form action="{{ route('store.index') }}" method="GET" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 space-y-5">
                    <input type="hidden" name="sort" value="{{ $sort }}">

                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <h2 class="text-base font-bold text-brand-dark">Hardware Filters</h2>
                        <a href="{{ route('store.index') }}" class="text-xs font-semibold text-brand-blue hover:text-brand-purple no-underline">Reset Filters</a>
                    </div>

                    <!-- Keyword -->
                    <div>
                        <label for="search" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Keyword / Chipset</label>
                        <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="e.g. Xiaomi, Leica, Dimensity" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                    </div>

                    <!-- Brand -->
                    <div>
                        <label for="brand" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Brand</label>
                        <select name="brand" id="brand" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">All Brands</option>
                            @foreach ($brands as $brandName)
                                <option value="{{ $brandName }}" @selected(request('brand') === $brandName)>{{ $brandName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- TTD Price Range -->
                    <div>
                        <span class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Price Range (TTD)</span>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="min_price" value="{{ request('min_price') }}" min="0" step="100" placeholder="Min TT$" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <input type="number" name="max_price" value="{{ request('max_price') }}" min="0" step="100" placeholder="Max TT$" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                        </div>
                    </div>

                    <!-- Minimum RAM -->
                    <div>
                        <label for="ram_gb" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Minimum RAM</label>
                        <select name="ram_gb" id="ram_gb" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">Any RAM</option>
                            <option value="8" @selected(request('ram_gb') == '8')>8GB+</option>
                            <option value="12" @selected(request('ram_gb') == '12')>12GB+</option>
                            <option value="16" @selected(request('ram_gb') == '16')>16GB</option>
                        </select>
                    </div>

                    <!-- Minimum Storage -->
                    <div>
                        <label for="storage_gb" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Minimum Storage</label>
                        <select name="storage_gb" id="storage_gb" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">Any Storage</option>
                            <option value="128" @selected(request('storage_gb') == '128')>128GB+</option>
                            <option value="256" @selected(request('storage_gb') == '256')>256GB+</option>
                            <option value="512" @selected(request('storage_gb') == '512')>512GB</option>
                        </select>
                    </div>

                    <!-- Display Refresh Rate -->
                    <div>
                        <label for="refresh_hz" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Refresh Rate</label>
                        <select name="refresh_hz" id="refresh_hz" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">Any Refresh Rate</option>
                            <option value="60" @selected(request('refresh_hz') == '60')>60Hz+</option>
                            <option value="120" @selected(request('refresh_hz') == '120')>120Hz+</option>
                            <option value="144" @selected(request('refresh_hz') == '144')>144Hz+</option>
                            <option value="165" @selected(request('refresh_hz') == '165')>165Hz</option>
                        </select>
                    </div>

                    <!-- IP Rating -->
                    <div>
                        <label for="ip_rating" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">IP Rating</label>
                        <select name="ip_rating" id="ip_rating" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">Any IP Rating</option>
                            <option value="IP68" @selected(strtoupper((string) request('ip_rating')) === 'IP68')>IP68</option>
                            <option value="IP67" @selected(strtoupper((string) request('ip_rating')) === 'IP67')>IP67</option>
                            <option value="IP65" @selected(strtoupper((string) request('ip_rating')) === 'IP65')>IP65</option>
                            <option value="IP54" @selected(strtoupper((string) request('ip_rating')) === 'IP54')>IP54</option>
                        </select>
                    </div>

                    <!-- Regional ROM Variant -->
                    <div>
                        <label for="rom_type" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Regional Firmware (ROM)</label>
                        <select name="rom_type" id="rom_type" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">All ROM Variants</option>
                            <option value="Global" @selected(strtoupper((string) request('rom_type')) === 'GLOBAL')>Global ROM</option>
                            <option value="EEA" @selected(strtoupper((string) request('rom_type')) === 'EEA')>EEA (European) ROM</option>
                            <option value="CN" @selected(strtoupper((string) request('rom_type')) === 'CN')>CN (Chinese) ROM</option>
                        </select>
                    </div>

                    <!-- Checkboxes -->
                    <div class="space-y-2.5 pt-1">
                        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                            <input type="checkbox" name="has_ois" value="1" @checked(request()->boolean('has_ois')) class="rounded border-gray-300 text-brand-purple focus:ring-brand-purple">
                            <span>Optical Image Stabilization (OIS)</span>
                        </label>
                        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                            <input type="checkbox" name="band_4" value="1" @checked(request()->boolean('band_4')) class="rounded border-gray-300 text-brand-purple focus:ring-brand-purple">
                            <span>Digicel/Bmobile Band 4 Verified</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-brand-purple hover:bg-brand-blue text-white text-sm font-semibold transition shadow-sm">
                        Apply Filters
                    </button>
                </form>
            </aside>

            <!-- Product Catalogue Grid -->
            <div class="lg:col-span-9">
                @if ($products->isEmpty())
                    <div class="bg-white rounded-xl border border-gray-200 p-12 text-center shadow-sm">
                        <h3 class="text-xl font-bold text-brand-dark">No Matching Smartphones Found</h3>
                        <p class="text-sm text-gray-500 mt-2 max-w-md mx-auto">
                            None of the smartphones in our inventory match your exact hardware and TTD price combination.
                        </p>
                        <a href="{{ route('store.index') }}" class="inline-flex items-center mt-6 px-5 py-2.5 rounded-lg bg-brand-blue hover:bg-brand-purple text-white text-sm font-semibold transition no-underline">
                            Reset Filters
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                        @foreach ($products as $product)
                            <div class="bg-white rounded-xl shadow-sm hover:shadow-xl transition duration-300 border border-gray-200 flex flex-col overflow-hidden">
                                <div class="p-4 pb-0 flex items-center justify-between gap-2">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($product->firmwareVariants as $variant)
                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $variant->isChineseRom() ? 'bg-amber-100 text-amber-800' : 'bg-blue-50 text-brand-blue' }}">
                                                {{ $variant->rom_type }}
                                            </span>
                                        @empty
                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-brand-blue">Global</span>
                                        @endforelse
                                    </div>
                                    @php
                                        $cardMatch = $matchMap[$product->id] ?? ['score' => $product->getMatchScore(), 'reason' => $product->getMatchSummary()];
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-brand-purple text-white shrink-0">
                                        {{ $cardMatch['score'] }}% Match
                                    </span>
                                </div>

                                <div class="h-48 bg-white flex items-center justify-center p-5">
                                    <img src="{{ $product->getImage() }}" alt="{{ $product->model_name ?? $product->title }}" class="h-40 w-auto object-contain">
                                </div>

                                <div class="p-5 pt-3 border-t border-gray-100 flex-grow flex flex-col justify-between">
                                    <div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-semibold uppercase tracking-wider text-brand-accent">{{ $product->brand_name }}</span>
                                            @if ($product->supportsBand4())
                                                <span class="text-[11px] font-semibold text-green-700 bg-green-50 px-2 py-0.5 rounded">Band 4 Ready</span>
                                            @else
                                                <span class="text-[11px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded">Check Bands</span>
                                            @endif
                                        </div>

                                        <h2 class="text-lg font-bold text-brand-dark mt-1">
                                            <a href="{{ route('store.details', $product->id) }}" class="text-brand-dark hover:text-brand-purple no-underline">
                                                {{ $product->model_name ?? $product->title }}
                                            </a>
                                        </h2>

                                        <p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $product->short_description }}</p>

                                        <div class="mt-3 flex flex-wrap gap-1.5 font-mono text-[11px] text-gray-700">
                                            <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $product->chipset }}</span>
                                            <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $product->ram_gb }}GB/{{ $product->storage_gb }}GB</span>
                                            <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $product->display_refresh_hz }}Hz</span>
                                            <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $product->main_camera_mp }}MP {{ $product->has_ois ? 'OIS' : '' }}</span>
                                            <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $product->ip_rating }}</span>
                                            <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $product->battery_mah }}mAh</span>
                                        </div>
                                    </div>

                                    <div class="mt-5 pt-3 border-t border-gray-100 flex flex-col gap-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <div>
                                                <span class="block text-[11px] text-gray-400 uppercase">Starting at</span>
                                                <span class="text-xl font-extrabold text-brand-dark">TT${{ number_format($product->getPrice(), 2) }}</span>
                                            </div>
                                            <a href="{{ route('store.details', $product->id) }}" class="px-3.5 py-2 rounded-lg bg-brand-blue hover:bg-brand-purple text-white text-xs font-semibold transition no-underline">
                                                View Specs &amp; ROMs
                                            </a>
                                        </div>

                                        @php
                                            $inCompare = in_array($product->id, (array) session('compare_ids', []), true);
                                        @endphp
                                        @if ($inCompare)
                                            <a href="{{ route('compare.index') }}" class="w-full text-center py-1.5 px-3 rounded-lg bg-purple-50 text-brand-purple border border-purple-200 text-xs font-semibold hover:bg-purple-100 transition no-underline">
                                                In Comparison &bull; View
                                            </a>
                                        @else
                                            <form action="{{ route('compare.add', $product->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="w-full py-1.5 px-3 rounded-lg bg-brand-light hover:bg-gray-200 text-gray-700 border border-gray-200 text-xs font-semibold transition">
                                                    + Add to Compare
                                                </button>
                                            </form>
                                        @endif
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
