@extends('layouts.app')

@section('content')
<!-- Hero Section -->
<div class="relative bg-white overflow-hidden shadow-sm border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-20">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 animate-fade-in-up">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider bg-purple-100 text-brand-purple mb-4">
                    Decision Intelligence for Mobile Telecommunications
                </span>
                <h1 class="text-4xl tracking-tight font-extrabold text-brand-dark sm:text-5xl md:text-6xl leading-tight">
                    Eliminate Choice Overload.
                    <span class="block text-transparent bg-clip-text bg-gradient-to-r from-brand-purple to-brand-blue">
                        Find Your True Hardware Match.
                    </span>
                </h1>
                <p class="mt-4 text-base text-gray-600 sm:text-lg max-w-2xl">
                    Discover boutique flagship killers from Xiaomi, Vivo, Nothing, and Sony — scored dynamically for Caribbean IP68 durability, high-contrast camera optics, and local Digicel/Bmobile AWS Band 4 compatibility.
                </p>
                <div class="mt-8 flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('store.index') }}" class="inline-flex items-center justify-center px-7 py-3.5 rounded-lg text-base font-semibold text-white bg-brand-purple hover:bg-brand-blue transition duration-200 shadow-md no-underline">
                        Browse Handset Catalogue
                    </a>
                    <a href="{{ route('store.index', ['sort' => 'match']) }}" class="inline-flex items-center justify-center px-7 py-3.5 rounded-lg text-base font-semibold text-brand-blue bg-brand-light hover:bg-gray-200 border border-gray-200 transition duration-200 no-underline">
                        Filter Top Heuristic Matches
                    </a>
                </div>
            </div>

            <div class="lg:col-span-5">
                @if ($heroProduct)
                    <div class="bg-gradient-to-br from-brand-light to-white rounded-2xl border border-gray-200 shadow-lg p-6 relative overflow-hidden">
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-blue-100 text-brand-blue">
                                {{ $heroProduct->getPrimaryRomLabel() }} &bull; {{ $heroProduct->supportsBand4() ? 'Band 4 Ready' : 'Check Bands' }}
                            </span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-brand-purple text-white shadow-sm">
                                {{ $heroProduct->getMatchScore() }}% Island Match Score
                            </span>
                        </div>
                        <div class="h-64 bg-white rounded-xl flex items-center justify-center p-4 border border-gray-100">
                            <img class="max-h-56 w-auto object-contain drop-shadow-xl" src="{{ $heroProduct->getImage() }}" alt="{{ $heroProduct->model_name ?? $heroProduct->title }}">
                        </div>
                        <div class="mt-5">
                            <div class="text-xs font-semibold uppercase tracking-wider text-brand-accent">{{ $heroProduct->brand_name }}</div>
                            <h2 class="text-xl font-bold text-brand-dark mt-0.5">{{ $heroProduct->model_name ?? $heroProduct->title }}</h2>
                            <p class="text-xs font-mono text-gray-600 mt-1.5">{{ $heroProduct->getMatchSummary() }}</p>
                            <div class="mt-4 flex items-center justify-between">
                                <span class="text-2xl font-extrabold text-brand-dark">TT${{ number_format($heroProduct->getPrice(), 2) }}</span>
                                <a href="{{ route('store.details', $heroProduct->id) }}" class="px-4 py-2 rounded-lg bg-brand-blue hover:bg-brand-purple text-white text-sm font-semibold transition no-underline">
                                    View Specs &amp; ROMs &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="bg-gradient-to-b from-brand-light to-white rounded-2xl border border-gray-200 p-8 flex items-center justify-center">
                        <img class="h-72 object-contain drop-shadow-2xl" src="{{ asset('images/hero_phone.jpg') }}" alt="Flagship Smartphone">
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- 3-Pillar Feature Callout Strip -->
<div class="bg-white border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="flex items-start gap-4 p-4 rounded-xl bg-brand-light/60 border border-gray-100">
                <div class="px-2.5 py-1.5 rounded-lg bg-purple-100 text-brand-purple font-mono text-xs font-bold shrink-0">[AI]</div>
                <div>
                    <h3 class="text-sm font-bold text-brand-dark">Transparent Heuristic Match Score</h3>
                    <p class="text-xs text-gray-600 mt-1">Weighted for Caribbean IP68 durability and high-contrast sunlight camera optics.</p>
                </div>
            </div>
            <div class="flex items-start gap-4 p-4 rounded-xl bg-brand-light/60 border border-gray-100">
                <div class="px-2.5 py-1.5 rounded-lg bg-blue-100 text-brand-blue font-mono text-xs font-bold shrink-0">[ROM]</div>
                <div>
                    <h3 class="text-sm font-bold text-brand-dark">Verified Regional Firmware</h3>
                    <p class="text-xs text-gray-600 mt-1">Explicit Global, EEA &amp; Chinese ROM selection with Digicel/Bmobile Band 4 verification.</p>
                </div>
            </div>
            <div class="flex items-start gap-4 p-4 rounded-xl bg-brand-light/60 border border-gray-100">
                <div class="px-2.5 py-1.5 rounded-lg bg-amber-100 text-amber-800 font-mono text-xs font-bold shrink-0">[XP]</div>
                <div>
                    <h3 class="text-sm font-bold text-brand-dark">Gamified VIP Loyalty Club</h3>
                    <p class="text-xs text-gray-600 mt-1">Earn XP across comparisons &amp; purchases to unlock Silver (5%) and Gold (10%) discounts.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Curated for Trinidad & Tobago: Top Heuristic Matches -->
<div class="bg-brand-light py-14 sm:py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-10">
            <div>
                <span class="text-xs font-semibold text-brand-purple tracking-wider uppercase">Curated for Trinidad &amp; Tobago</span>
                <h2 class="mt-1 text-3xl font-extrabold tracking-tight text-brand-dark sm:text-4xl">
                    Top Heuristic Matches
                </h2>
            </div>
            <a href="{{ route('store.index') }}" class="text-sm font-semibold text-brand-blue hover:text-brand-purple no-underline">
                View All Boutique Handsets &rarr;
            </a>
        </div>

        @if ($featuredProducts->isEmpty())
            <div class="bg-white rounded-xl border border-gray-200 p-10 text-center">
                <p class="text-gray-600 text-base">No active handsets are available yet. Please seed or add boutique devices in the Admin Panel.</p>
            </div>
        @else
            <div class="grid gap-6 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($featuredProducts as $product)
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden hover:shadow-xl transition duration-300 border border-gray-200 flex flex-col">
                        <div class="p-4 pb-0 flex items-center justify-between gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-gray-100 text-gray-800">
                                {{ $product->getPrimaryRomLabel() }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-brand-purple text-white">
                                {{ $product->getMatchScore() }}% Match
                            </span>
                        </div>
                        <div class="h-52 bg-white flex items-center justify-center p-6">
                            <img src="{{ $product->getImage() }}" alt="{{ $product->model_name ?? $product->title }}" class="h-44 w-auto object-contain">
                        </div>
                        <div class="p-5 pt-2 flex-grow flex flex-col justify-between border-t border-gray-100">
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-wider text-brand-accent">{{ $product->brand_name }}</div>
                                <h3 class="text-lg font-bold text-brand-dark mt-0.5">{{ $product->model_name ?? $product->title }}</h3>
                                <p class="text-xs font-mono text-gray-500 mt-1.5">
                                    {{ $product->ip_rating }} &bull; {{ $product->display_refresh_hz }}Hz &bull; {{ $product->main_camera_mp }}MP {{ $product->has_ois ? 'OIS' : '' }}
                                </p>
                            </div>
                            <div class="mt-5 flex items-center justify-between">
                                <span class="text-xl font-extrabold text-brand-dark">TT${{ number_format($product->getPrice(), 2) }}</span>
                                <a href="{{ route('store.details', $product->id) }}" class="px-3.5 py-2 rounded-lg bg-brand-blue hover:bg-brand-purple text-white text-xs font-semibold transition no-underline">
                                    View Specs
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
