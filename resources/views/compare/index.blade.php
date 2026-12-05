@extends('layouts.app')

@section('content')
@php
    $canHighlight = $products->count() >= 2;
@endphp

<div class="bg-brand-light py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header Bar -->
        <div class="bg-white rounded-lg border border-gray-200 p-5 mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-brand-dark">
                    Smartphone Comparison ({{ $products->count() }}/{{ $maxDevices }})
                </h1>
                <p class="text-sm text-gray-600 mt-1">
                    Compare up to {{ $maxDevices }} phones side by side across IP rating, camera optics, refresh rate, and Digicel/Bmobile AWS Band 4 support.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('store.index') }}" class="px-4 py-2 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition no-underline">
                    Browse Products
                </a>

                @if ($products->isNotEmpty())
                    <form action="{{ route('compare.clear') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-sm font-semibold transition">
                            Clear All
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- XP / Tech Enthusiast Badge Banner -->
        @if ($xpJustAwarded > 0)
            <div class="mb-6 bg-brand-dark text-white rounded-lg p-4 border border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="px-2.5 py-1 rounded-md bg-brand-purple text-white text-xs font-semibold tabular-nums">+{{ $xpJustAwarded }} XP</span>
                    <div>
                        <p class="text-sm font-bold">Tech Enthusiast Milestone Earned!</p>
                        <p class="text-xs text-gray-300 tabular-nums">You earned +{{ $xpJustAwarded }} XP for comparing smartphones side by side. Current balance: {{ Auth::user()->xp_points }} XP ({{ Auth::user()->vip_tier }} VIP).</p>
                    </div>
                </div>
            </div>
        @elseif ($hasTechEnthusiastBadge && $canHighlight)
            <div class="mb-6 bg-purple-50 border border-purple-200 text-brand-purple rounded-lg px-4 py-3 text-xs font-semibold flex items-center justify-between gap-2 tabular-nums">
                <span>Tech Enthusiast Badge Active &middot; Session comparison XP already claimed.</span>
                <span>{{ Auth::user()->vip_tier }} VIP ({{ Auth::user()->xp_points }} XP)</span>
            </div>
        @elseif ($products->count() === 1)
            <div class="mb-6 bg-blue-50 border border-blue-200 text-brand-blue rounded-lg px-4 py-3 text-sm">
                Add at least <strong>1 more smartphone</strong> below to highlight winning specs and earn <strong>+30 XP</strong>.
            </div>
        @endif

        @if ($products->isEmpty())
            <div class="bg-white rounded-lg border border-gray-200 p-10 text-center mb-8">
                <h2 class="text-xl font-bold text-brand-dark">Your Comparison List Is Empty</h2>
                <p class="text-sm text-gray-600 mt-2 max-w-lg mx-auto">
                    Select up to 3 smartphones to compare Smart Match Scores, TTD pricing, IP ratings, camera OIS, and Regional ROM compatibility side by side.
                </p>
                <a href="{{ route('store.index') }}" class="inline-flex items-center mt-5 px-5 py-2.5 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition no-underline">
                    Browse Products &rarr;
                </a>
            </div>
        @else
            <!-- Desktop & Tablet Side-by-Side Comparison Table -->
            <div class="hidden md:block bg-white rounded-lg border border-gray-200 overflow-hidden mb-8">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50">
                                <th class="w-52 p-4 align-top text-xs font-semibold text-gray-600">
                                    Specification
                                </th>
                                @foreach ($products as $product)
                                    <th class="p-4 align-top border-l border-gray-200 min-w-[230px]">
                                        <div class="flex items-center justify-between gap-2 mb-3">
                                            <span class="text-xs font-semibold text-brand-blue">{{ $product->brand_name }}</span>
                                            <form action="{{ route('compare.remove', $product->id) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-800 transition">
                                                    Remove &times;
                                                </button>
                                            </form>
                                        </div>

                                        <div class="h-32 bg-white rounded-lg border border-gray-100 flex items-center justify-center p-2 mb-3">
                                            <img src="{{ $product->getImage() }}" alt="{{ $product->model_name ?? $product->title }}" class="max-h-24 w-auto object-contain">
                                        </div>

                                        <h2 class="text-sm font-bold text-brand-dark leading-snug">
                                            <a href="{{ route('store.details', $product->id) }}" class="text-brand-dark hover:text-brand-purple no-underline">
                                                {{ $product->model_name ?? $product->title }}
                                            </a>
                                        </h2>

                                        <div class="mt-3">
                                            <a href="{{ route('store.details', $product->id) }}" class="inline-flex items-center justify-center w-full px-3 py-1.5 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-xs font-semibold transition no-underline">
                                                View Specs &amp; ROMs
                                            </a>
                                        </div>
                                    </th>
                                @endforeach

                                @if ($products->count() < $maxDevices)
                                    <th class="p-4 align-middle border-l border-dashed border-gray-300 bg-gray-50/50 text-center min-w-[190px]">
                                        <p class="text-xs font-medium text-gray-500">Slot {{ $products->count() + 1 }} of {{ $maxDevices }}</p>
                                        <p class="text-sm text-gray-600 mt-1">Add another device</p>
                                        <a href="{{ route('store.index') }}" class="inline-flex items-center mt-3 px-4 py-1.5 rounded-lg border border-gray-300 bg-white text-brand-blue hover:border-brand-purple text-xs font-semibold transition no-underline">
                                            + Add Phone
                                        </a>
                                    </th>
                                @endif
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr>
                                <td class="p-4 font-semibold text-gray-700 bg-gray-50/50">Smart Match Score</td>
                                @foreach ($products as $product)
                                    @php
                                        $score = $product->getMatchScore();
                                        $isBest = $canHighlight && $best['match_score'] !== null && $score === $best['match_score'];
                                    @endphp
                                    <td class="p-4 border-l border-gray-200 {{ $isBest ? 'bg-green-50/60' : '' }}">
                                        <div class="flex items-center gap-2 tabular-nums">
                                            <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-purple-50 text-brand-purple border border-purple-200">{{ $score }}% Match</span>
                                            @if ($isBest)
                                                <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-green-100 text-green-800">Top Match</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-gray-500 mt-1">{{ $product->getMatchSummary() }}</p>
                                    </td>
                                @endforeach
                                @if ($products->count() < $maxDevices)
                                    <td class="p-4 border-l border-dashed border-gray-200 bg-gray-50/30 text-center text-gray-400">&mdash;</td>
                                @endif
                            </tr>

                            <tr>
                                <td class="p-4 font-semibold text-gray-700 bg-gray-50/50">Starting Price (TTD)</td>
                                @foreach ($products as $product)
                                    @php
                                        $price = $product->getPrice();
                                        $isBest = $canHighlight && $best['price_ttd'] !== null && abs($price - (float) $best['price_ttd']) < 0.01;
                                    @endphp
                                    <td class="p-4 border-l border-gray-200 {{ $isBest ? 'bg-green-50/60' : '' }}">
                                        <div class="flex items-center gap-2 tabular-nums">
                                            <span class="text-base font-bold text-brand-dark">TT${{ number_format($price, 2) }}</span>
                                            @if ($isBest)
                                                <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-green-100 text-green-800">Best Value</span>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                                @if ($products->count() < $maxDevices)
                                    <td class="p-4 border-l border-dashed border-gray-200 bg-gray-50/30 text-center text-gray-400">&mdash;</td>
                                @endif
                            </tr>

                            <tr>
                                <td class="p-4 font-semibold text-gray-700 bg-gray-50/50">Regional ROMs &amp; AWS Band 4</td>
                                @foreach ($products as $product)
                                    @php
                                        $romSummary = $product->firmwareVariants->pluck('rom_type')->unique()->implode(', ') ?: 'Global';
                                    @endphp
                                    <td class="p-4 border-l border-gray-200 {{ $canHighlight && $product->supportsBand4() ? 'bg-green-50/30' : '' }}">
                                        <p class="text-xs font-semibold text-brand-dark mb-1">{{ $romSummary }}</p>
                                        @if ($product->supportsBand4())
                                            <span class="text-xs font-medium text-green-700">AWS Band 4 Verified (Digicel/Bmobile)</span>
                                        @else
                                            <span class="text-xs font-medium text-amber-700">No Verified AWS Band 4</span>
                                        @endif
                                    </td>
                                @endforeach
                                @if ($products->count() < $maxDevices)
                                    <td class="p-4 border-l border-dashed border-gray-200 bg-gray-50/30 text-center text-gray-400">&mdash;</td>
                                @endif
                            </tr>

                            <tr>
                                <td class="p-4 font-semibold text-gray-700 bg-gray-50/50">Chipset / Processor</td>
                                @foreach ($products as $product)
                                    <td class="p-4 border-l border-gray-200 text-xs font-semibold text-brand-dark">
                                        {{ $product->chipset }}
                                    </td>
                                @endforeach
                                @if ($products->count() < $maxDevices)
                                    <td class="p-4 border-l border-dashed border-gray-200 bg-gray-50/30 text-center text-gray-400">&mdash;</td>
                                @endif
                            </tr>

                            <tr>
                                <td class="p-4 font-semibold text-gray-700 bg-gray-50/50">RAM &amp; Storage</td>
                                @foreach ($products as $product)
                                    @php
                                        $bestRam = $canHighlight && $best['ram_gb'] !== null && (int) $product->ram_gb === (int) $best['ram_gb'];
                                        $bestStorage = $canHighlight && $best['storage_gb'] !== null && (int) $product->storage_gb === (int) $best['storage_gb'];
                                    @endphp
                                    <td class="p-4 border-l border-gray-200 {{ ($bestRam && $bestStorage) ? 'bg-green-50/60' : '' }}">
                                        <div class="flex items-center gap-2 font-semibold text-brand-dark tabular-nums">
                                            <span>{{ $product->ram_gb }}GB RAM / {{ $product->storage_gb }}GB</span>
                                            @if ($bestRam && $bestStorage)
                                                <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-green-100 text-green-800">Best</span>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                                @if ($products->count() < $maxDevices)
                                    <td class="p-4 border-l border-dashed border-gray-200 bg-gray-50/30 text-center text-gray-400">&mdash;</td>
                                @endif
                            </tr>

                            <tr>
                                <td class="p-4 font-semibold text-gray-700 bg-gray-50/50">Refresh Rate</td>
                                @foreach ($products as $product)
                                    @php
                                        $isBest = $canHighlight && $best['display_refresh_hz'] !== null && (int) $product->display_refresh_hz === (int) $best['display_refresh_hz'];
                                    @endphp
                                    <td class="p-4 border-l border-gray-200 {{ $isBest ? 'bg-green-50/60' : '' }}">
                                        <div class="flex items-center gap-2 font-semibold text-brand-dark tabular-nums">
                                            <span>{{ $product->display_refresh_hz }}Hz</span>
                                            @if ($isBest)
                                                <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-green-100 text-green-800">Smoothest</span>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                                @if ($products->count() < $maxDevices)
                                    <td class="p-4 border-l border-dashed border-gray-200 bg-gray-50/30 text-center text-gray-400">&mdash;</td>
                                @endif
                            </tr>

                            <tr>
                                <td class="p-4 font-semibold text-gray-700 bg-gray-50/50">Main Camera &amp; OIS</td>
                                @foreach ($products as $product)
                                    @php
                                        $isBest = $canHighlight && $best['main_camera_mp'] !== null && (int) $product->main_camera_mp === (int) $best['main_camera_mp'] && $product->has_ois;
                                    @endphp
                                    <td class="p-4 border-l border-gray-200 {{ $isBest ? 'bg-green-50/60' : '' }}">
                                        <div class="flex items-center gap-2 font-semibold text-brand-dark tabular-nums">
                                            <span>{{ $product->main_camera_mp }}MP ({{ $product->has_ois ? 'OIS Enabled' : 'Standard EIS' }})</span>
                                            @if ($isBest)
                                                <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-green-100 text-green-800">Best Optics</span>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                                @if ($products->count() < $maxDevices)
                                    <td class="p-4 border-l border-dashed border-gray-200 bg-gray-50/30 text-center text-gray-400">&mdash;</td>
                                @endif
                            </tr>

                            <tr>
                                <td class="p-4 font-semibold text-gray-700 bg-gray-50/50">IP Rating</td>
                                @foreach ($products as $product)
                                    @php
                                        $ipRank = \App\Http\Controllers\CompareController::ipRatingRank($product->ip_rating);
                                        $isBest = $canHighlight && $best['ip_rank'] !== null && $ipRank === (int) $best['ip_rank'] && $ipRank > 0;
                                    @endphp
                                    <td class="p-4 border-l border-gray-200 {{ $isBest ? 'bg-green-50/60' : '' }}">
                                        <div class="flex items-center gap-2 font-semibold text-brand-dark">
                                            <span>{{ $product->ip_rating }}</span>
                                            @if ($isBest)
                                                <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-green-100 text-green-800">Best IP Rating</span>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                                @if ($products->count() < $maxDevices)
                                    <td class="p-4 border-l border-dashed border-gray-200 bg-gray-50/30 text-center text-gray-400">&mdash;</td>
                                @endif
                            </tr>

                            <tr>
                                <td class="p-4 font-semibold text-gray-700 bg-gray-50/50">Battery Capacity</td>
                                @foreach ($products as $product)
                                    @php
                                        $isBest = $canHighlight && $best['battery_mah'] !== null && (int) $product->battery_mah === (int) $best['battery_mah'];
                                    @endphp
                                    <td class="p-4 border-l border-gray-200 {{ $isBest ? 'bg-green-50/60' : '' }}">
                                        <div class="flex items-center gap-2 font-semibold text-brand-dark tabular-nums">
                                            <span>{{ $product->battery_mah }}mAh</span>
                                            @if ($isBest)
                                                <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-green-100 text-green-800">Longest Endurance</span>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                                @if ($products->count() < $maxDevices)
                                    <td class="p-4 border-l border-dashed border-gray-200 bg-gray-50/30 text-center text-gray-400">&mdash;</td>
                                @endif
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Mobile Stacked Comparison Cards (NFR04 Responsive) -->
            <div class="md:hidden space-y-5 mb-8">
                @foreach ($products as $product)
                    <div class="bg-white rounded-lg border border-gray-200 p-5">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="text-xs font-semibold text-brand-blue">{{ $product->brand_name }}</span>
                            <form action="{{ route('compare.remove', $product->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-600">Remove &times;</button>
                            </form>
                        </div>

                        <div class="flex items-center gap-4 pb-4 border-b border-gray-100">
                            <img src="{{ $product->getImage() }}" alt="{{ $product->model_name ?? $product->title }}" class="h-20 w-20 object-contain rounded-lg border border-gray-100 p-1">
                            <div>
                                <h2 class="text-base font-bold text-brand-dark">{{ $product->model_name ?? $product->title }}</h2>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-md text-xs font-semibold bg-purple-50 text-brand-purple border border-purple-200 tabular-nums">{{ $product->getMatchScore() }}% Match</span>
                                <p class="text-lg font-bold text-brand-dark mt-1 tabular-nums">TT${{ number_format($product->getPrice(), 2) }}</p>
                            </div>
                        </div>

                        <dl class="mt-4 space-y-2 text-xs tabular-nums">
                            <div class="flex justify-between py-1 border-b border-gray-50">
                                <dt class="text-gray-500">Chipset</dt>
                                <dd class="font-semibold text-brand-dark">{{ $product->chipset }}</dd>
                            </div>
                            <div class="flex justify-between py-1 border-b border-gray-50">
                                <dt class="text-gray-500">RAM / Storage</dt>
                                <dd class="font-semibold text-brand-dark">{{ $product->ram_gb }}GB / {{ $product->storage_gb }}GB</dd>
                            </div>
                            <div class="flex justify-between py-1 border-b border-gray-50">
                                <dt class="text-gray-500">Refresh Rate</dt>
                                <dd class="font-semibold text-brand-dark">{{ $product->display_refresh_hz }}Hz</dd>
                            </div>
                            <div class="flex justify-between py-1 border-b border-gray-50">
                                <dt class="text-gray-500">Camera</dt>
                                <dd class="font-semibold text-brand-dark">{{ $product->main_camera_mp }}MP {{ $product->has_ois ? 'OIS' : 'EIS' }}</dd>
                            </div>
                            <div class="flex justify-between py-1 border-b border-gray-50">
                                <dt class="text-gray-500">IP Rating</dt>
                                <dd class="font-semibold text-brand-dark">{{ $product->ip_rating }}</dd>
                            </div>
                            <div class="flex justify-between py-1 border-b border-gray-50">
                                <dt class="text-gray-500">Battery</dt>
                                <dd class="font-semibold text-brand-dark">{{ $product->battery_mah }}mAh</dd>
                            </div>
                            <div class="flex justify-between py-1">
                                <dt class="text-gray-500">AWS Band 4</dt>
                                <dd class="font-semibold {{ $product->supportsBand4() ? 'text-green-700' : 'text-amber-700' }}">
                                    {{ $product->supportsBand4() ? 'Verified' : 'Check Bands' }}
                                </dd>
                            </div>
                        </dl>

                        <a href="{{ route('store.details', $product->id) }}" class="mt-4 block w-full text-center px-4 py-2 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-xs font-semibold no-underline">
                            View Specs &amp; ROMs
                        </a>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Search & Quick-Add Handsets (when fewer than 3 devices selected) -->
        @if ($products->count() < $maxDevices)
            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-brand-dark">Search &amp; Add Smartphones to Compare</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Search by brand, model, or chipset to add another smartphone directly to your comparison.
                        </p>
                    </div>
                    <a href="{{ route('store.index') }}" class="text-xs font-semibold text-brand-blue hover:text-brand-purple no-underline shrink-0">View Full Catalogue &rarr;</a>
                </div>

                <form action="{{ route('compare.index') }}" method="GET" class="mb-5 flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <label for="compare-search" class="sr-only">Search smartphones to compare</label>
                        <input
                            type="text"
                            id="compare-search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Search by brand, model, or chipset (e.g. Xiaomi, Vivo, Snapdragon, Nothing)..."
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple"
                        >
                    </div>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition shrink-0">
                        Search Handsets
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('compare.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-semibold text-center transition no-underline shrink-0">
                            Clear Search
                        </a>
                    @endif
                </form>

                @if ($suggestedProducts->isEmpty())
                    <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-8 text-center">
                        <p class="text-sm font-semibold text-brand-dark">
                            No available smartphones matched &ldquo;{{ $search }}&rdquo;.
                        </p>
                        <p class="text-xs text-gray-500 mt-1">
                            Try searching another brand or chipset, or clear your search to see top picks.
                        </p>
                        @if ($search !== '')
                            <a href="{{ route('compare.index') }}" class="inline-flex items-center mt-4 px-4 py-2 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-xs font-semibold transition no-underline">
                                Clear Search
                            </a>
                        @endif
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach ($suggestedProducts as $suggested)
                            <div class="bg-white rounded-lg border border-gray-200 hover:border-gray-300 transition p-4 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <span class="text-xs font-semibold text-brand-blue">{{ $suggested->brand_name }}</span>
                                        <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-purple-50 text-brand-purple border border-purple-200 tabular-nums">{{ $suggested->getMatchScore() }}% Match</span>
                                    </div>
                                    <h3 class="text-sm font-bold text-brand-dark">{{ $suggested->model_name ?? $suggested->title }}</h3>
                                    <p class="text-xs text-gray-500 mt-1 tabular-nums">{{ $suggested->ip_rating }} &middot; {{ $suggested->display_refresh_hz }}Hz &middot; {{ $suggested->battery_mah }}mAh</p>
                                    <p class="text-base font-bold text-brand-dark mt-2 tabular-nums">TT${{ number_format($suggested->getPrice(), 2) }}</p>
                                </div>

                                <form action="{{ route('compare.add', $suggested->id) }}" method="POST" class="mt-3">
                                    @csrf
                                    <button type="submit" class="w-full py-2 px-3 rounded-lg bg-white hover:bg-brand-purple hover:text-white text-brand-dark border border-gray-300 hover:border-brand-purple text-xs font-semibold transition">
                                        + Add to Compare
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
