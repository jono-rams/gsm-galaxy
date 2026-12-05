@extends('layouts.app')

@section('content')
<div class="bg-brand-light py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-brand-dark tabular-nums">
                    Your Cart ({{ $cartItems->sum('quantity') }})
                </h1>
                <p class="text-sm text-gray-600 mt-0.5">Review your selected smartphones, regional ROMs, and automatic VIP discount.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('orders.index') }}" class="px-4 py-2 rounded-lg bg-white border border-gray-300 text-gray-700 hover:border-brand-purple hover:text-brand-purple text-sm font-semibold transition no-underline">
                    My Orders
                </a>
                <a href="{{ route('store.index') }}" class="px-4 py-2 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition no-underline">
                    Continue Shopping
                </a>
            </div>
        </div>

        @if ($cartItems->isEmpty())
            <div class="bg-white rounded-lg border border-gray-200 p-10 text-center">
                <h2 class="text-xl font-bold text-brand-dark">Your Shopping Cart Is Empty</h2>
                <p class="text-sm text-gray-600 mt-2 max-w-md mx-auto">
                    Explore our Trinidad &amp; Tobago unlocked smartphones with verified Global, EEA, and Chinese ROM options.
                </p>
                <a href="{{ route('store.index') }}" class="inline-flex items-center mt-5 px-5 py-2.5 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition no-underline">
                    Browse Products &rarr;
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Cart Items List -->
                <div class="lg:col-span-8 space-y-4">
                    @foreach ($cartItems as $item)
                        @php
                            $product = $item->product;
                            $variant = $item->firmwareVariant;
                            $unitPrice = $item->getUnitPriceTtd();
                            $lineSubtotal = $item->getSubtotalTtd();
                            $maxStock = $variant
                                ? (int) $variant->stock_quantity
                                : (int) ($product?->stock_quantity ?: $product?->quantity ?? 10);
                        @endphp
                        <div class="bg-white rounded-lg border border-gray-200 p-5 flex flex-col sm:flex-row gap-5">
                            <div class="h-24 w-24 shrink-0 bg-brand-light rounded-lg border border-gray-100 flex items-center justify-center p-2 mx-auto sm:mx-0">
                                <img src="{{ $product ? $product->getImage() : asset('images/hero_phone.jpg') }}" alt="{{ $product?->model_name ?? 'Smartphone' }}" class="max-h-20 w-auto object-contain">
                            </div>

                            <div class="flex-1 flex flex-col justify-between">
                                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                                    <div>
                                        <span class="text-xs font-semibold text-brand-blue">{{ $product?->brand_name }}</span>
                                        <h2 class="text-base font-bold text-brand-dark">
                                            @if ($product)
                                                <a href="{{ route('store.details', $product->id) }}" class="text-brand-dark hover:text-brand-purple no-underline">
                                                    {{ $product->model_name ?? $product->title }}
                                                </a>
                                            @else
                                                Unlocked Smartphone
                                            @endif
                                        </h2>
                                        <p class="mt-1 text-xs text-gray-500">
                                            @if ($variant)
                                                <span class="font-semibold {{ $variant->isChineseRom() ? 'text-amber-800' : 'text-brand-dark' }}">{{ $variant->rom_type }} ROM</span>
                                                &middot;
                                                <span class="{{ $variant->supports_band_4 ? 'text-green-700' : 'text-amber-700' }}">
                                                    {{ $variant->supports_band_4 ? 'AWS Band 4 Verified' : 'No AWS Band 4' }}
                                                </span>
                                            @else
                                                <span class="font-semibold text-brand-dark">Global ROM</span>
                                            @endif
                                        </p>
                                    </div>

                                    <div class="text-left sm:text-right tabular-nums">
                                        <span class="block text-xs text-gray-500">Unit: TT${{ number_format($unitPrice, 2) }}</span>
                                        <span class="text-lg font-bold text-brand-dark">TT${{ number_format($lineSubtotal, 2) }}</span>
                                    </div>
                                </div>

                                <div class="mt-4 pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
                                    <form action="{{ route('cart.update', $item->id) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <label for="qty-{{ $item->id }}" class="text-xs font-medium text-gray-600">Qty:</label>
                                        <input
                                            type="number"
                                            id="qty-{{ $item->id }}"
                                            name="quantity"
                                            value="{{ $item->quantity }}"
                                            min="1"
                                            max="{{ max(1, $maxStock) }}"
                                            class="w-16 rounded-lg border-gray-300 text-center text-sm font-semibold focus:border-brand-purple focus:ring-brand-purple tabular-nums"
                                        >
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-white hover:bg-gray-50 text-brand-dark border border-gray-300 text-xs font-semibold transition">
                                            Update
                                        </button>
                                    </form>

                                    <form action="{{ route('cart.destroy', $item->id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-800 transition">
                                            Remove Item
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Order Summary & VIP Discount Preview (AF06) -->
                <div class="lg:col-span-4">
                    <div class="bg-white rounded-lg border border-gray-200 p-6 sticky top-6">
                        <h2 class="text-lg font-bold text-brand-dark pb-4 border-b border-gray-200">Order Summary</h2>

                        <div class="mt-4 p-3.5 rounded-lg bg-purple-50 border border-purple-200 flex items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-bold text-brand-purple block">{{ $totals['vip_tier'] }} VIP Tier</span>
                                <span class="text-xs text-gray-600">
                                    @if ($totals['discount_percent'] > 0)
                                        Automatic {{ $totals['discount_percent'] }}% loyalty discount active
                                    @else
                                        Earn 250 XP for Silver (5% off) or 600 XP for Gold (10% off)
                                    @endif
                                </span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-brand-purple text-white shrink-0 tabular-nums">
                                {{ $totals['discount_percent'] }}% OFF
                            </span>
                        </div>

                        <dl class="mt-5 space-y-2.5 text-sm tabular-nums">
                            <div class="flex justify-between">
                                <dt class="text-gray-600">Subtotal</dt>
                                <dd class="font-semibold text-brand-dark">TT${{ number_format($totals['subtotal_ttd'], 2) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-600">{{ $totals['vip_tier'] }} VIP Discount ({{ $totals['discount_percent'] }}%)</dt>
                                <dd class="font-semibold {{ $totals['discount_ttd'] > 0 ? 'text-green-700' : 'text-gray-500' }}">
                                    -TT${{ number_format($totals['discount_ttd'], 2) }}
                                </dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-600">Shipping</dt>
                                <dd class="text-xs font-semibold {{ $qualifiesFreeExpress ? 'text-green-700' : 'text-gray-500' }}">
                                    {{ $qualifiesFreeExpress ? 'Free Express Eligible!' : 'Calculated at checkout' }}
                                </dd>
                            </div>
                            <div class="pt-3 border-t border-gray-200 flex justify-between items-baseline">
                                <dt class="text-base font-bold text-brand-dark">Estimated Total</dt>
                                <dd class="text-2xl font-bold text-brand-dark">TT${{ number_format($totals['net_subtotal_ttd'], 2) }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4 p-3 rounded-lg bg-gray-50 border border-gray-200 text-xs text-gray-700 flex items-center justify-between tabular-nums">
                            <span class="font-medium">Estimated Loyalty Reward</span>
                            <span class="font-bold text-brand-purple">+{{ $totals['estimated_xp'] }} XP</span>
                        </div>

                        <a href="{{ route('checkout.index') }}" class="mt-5 block w-full text-center py-3 px-6 rounded-lg bg-brand-purple hover:bg-purple-900 text-white font-semibold text-sm transition no-underline">
                            Proceed to Checkout &rarr;
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
