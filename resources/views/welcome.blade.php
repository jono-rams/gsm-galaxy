@extends('layouts.app')

@section('content')
<!-- Grounded Retail Header Banner -->
<section class="bg-white border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-7">
                <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-brand-dark">
                    Unlocked Smartphones for Trinidad &amp; Tobago.
                </h1>
                <p class="mt-3 text-base text-gray-600 max-w-2xl">
                    Verified Global, EEA, and CN ROMs from Xiaomi, Vivo, Nothing, and Sony with AWS Band 4 checks and transparent Smart Match Scores.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('store.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-brand-purple hover:bg-purple-900 transition no-underline">
                        Browse Products
                    </a>
                    <a href="{{ route('wizard.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg text-sm font-semibold text-brand-blue bg-white hover:bg-gray-50 border border-gray-300 transition no-underline">
                        Discovery Wizard
                    </a>
                </div>
            </div>

            <div class="lg:col-span-5">
                @if ($heroProduct)
                    @php
                        $heroMatch = $matchMap[$heroProduct->id] ?? ['score' => $heroProduct->getMatchScore(), 'reason' => $heroProduct->getMatchSummary()];
                    @endphp
                    <div class="bg-white rounded-lg border border-gray-200 hover:border-gray-300 transition p-5">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="text-xs font-medium text-gray-500">
                                {{ $heroProduct->getPrimaryRomLabel() }} &middot; {{ $heroProduct->supportsBand4() ? 'Band 4 Ready' : 'Check Bands' }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-purple-50 text-brand-purple border border-purple-200 tabular-nums">
                                {{ $heroMatch['score'] }}% Smart Match Score
                            </span>
                        </div>

                        <div class="flex items-center gap-5">
                            <div class="h-32 w-28 shrink-0 bg-brand-light rounded-lg flex items-center justify-center p-2 border border-gray-100">
                                <img class="max-h-28 w-auto object-contain" src="{{ $heroProduct->getImage() }}" alt="{{ $heroProduct->model_name ?? $heroProduct->title }}">
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-semibold text-brand-blue">{{ $heroProduct->brand_name }}</div>
                                <h2 class="text-lg font-bold text-brand-dark mt-0.5 truncate">{{ $heroProduct->model_name ?? $heroProduct->title }}</h2>
                                <p class="text-xs text-gray-500 mt-1">{{ $heroMatch['reason'] }}</p>
                                <div class="mt-3 flex items-center justify-between gap-2">
                                    <span class="text-xl font-bold text-brand-dark tabular-nums">TT${{ number_format($heroProduct->getPrice(), 2) }}</span>
                                    <a href="{{ route('store.details', $heroProduct->id) }}" class="text-sm font-semibold text-brand-blue hover:text-brand-purple no-underline">
                                        View Specs &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<!-- Top Picks Product Grid (High on the Page) -->
<section class="bg-brand-light py-10 sm:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-6">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-brand-dark">Top Picks for You</h2>
                <p class="text-sm text-gray-600 mt-1">Curated for Trinidad &amp; Tobago with local Digicel and Bmobile AWS Band 4 verification.</p>
            </div>
            <a href="{{ route('store.index') }}" class="text-sm font-semibold text-brand-blue hover:text-brand-purple no-underline">
                View All Products &rarr;
            </a>
        </div>

        @if ($featuredProducts->isEmpty())
            <div class="bg-white rounded-lg border border-gray-200 p-8 text-center">
                <p class="text-gray-600 text-sm">No active smartphones are available yet.</p>
            </div>
        @else
            <div class="grid gap-5 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($featuredProducts as $product)
                    @php
                        $cardMatch = $matchMap[$product->id] ?? ['score' => $product->getMatchScore(), 'reason' => $product->getMatchSummary()];
                    @endphp
                    <div class="bg-white rounded-lg border border-gray-200 hover:border-gray-300 transition flex flex-col overflow-hidden">
                        <div class="p-4 pb-0 flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-gray-500">{{ $product->brand_name }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-purple-50 text-brand-purple border border-purple-200 tabular-nums">
                                {{ $cardMatch['score'] }}% Match
                            </span>
                        </div>
                        <div class="h-44 bg-white flex items-center justify-center p-4">
                            <img src="{{ $product->getImage() }}" alt="{{ $product->model_name ?? $product->title }}" class="h-36 w-auto object-contain">
                        </div>
                        <div class="p-4 pt-3 flex-grow flex flex-col justify-between border-t border-gray-100">
                            <div>
                                <h3 class="text-base font-bold text-brand-dark">
                                    <a href="{{ route('store.details', $product->id) }}" class="text-brand-dark hover:text-brand-purple no-underline">
                                        {{ $product->model_name ?? $product->title }}
                                    </a>
                                </h3>
                                <p class="text-xs text-gray-500 mt-1 tabular-nums">
                                    {{ $product->ram_gb }}GB/{{ $product->storage_gb }}GB &middot; {{ $product->display_refresh_hz }}Hz &middot; {{ $product->ip_rating }} &middot; {{ $product->main_camera_mp }}MP {{ $product->has_ois ? 'OIS' : '' }}
                                </p>
                            </div>
                            <div class="mt-4 pt-3 border-t border-gray-100 flex flex-col gap-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-lg font-bold text-brand-dark tabular-nums">TT${{ number_format($product->getPrice(), 2) }}</span>
                                    <a href="{{ route('store.details', $product->id) }}" class="text-xs font-semibold text-brand-blue hover:text-brand-purple no-underline">
                                        View Specs &rarr;
                                    </a>
                                </div>
                                <a href="{{ route('cart.addfromstorepage', $product->id) }}" class="w-full text-center py-1.5 px-3 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-xs font-semibold transition no-underline">
                                    Add to Cart
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Compact Value Pillars -->
        <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h3 class="text-sm font-bold text-brand-dark">Transparent Smart Match Score</h3>
                <p class="text-xs text-gray-600 mt-1">Every device is scored openly on IP rating, camera OIS, battery capacity, and local band support.</p>
            </div>
            <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h3 class="text-sm font-bold text-brand-dark">Verified Regional Firmware</h3>
                <p class="text-xs text-gray-600 mt-1">Clear Global, EEA, and Chinese ROM selection with Digicel and Bmobile AWS Band 4 verification.</p>
            </div>
            <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h3 class="text-sm font-bold text-brand-dark">VIP Loyalty Discounts</h3>
                <p class="text-xs text-gray-600 mt-1">Earn XP from comparisons, reviews, and orders to unlock Silver (5%) and Gold (10%) automatic discounts.</p>
            </div>
        </div>
    </div>
</section>
@endsection
