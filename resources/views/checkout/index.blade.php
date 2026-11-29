@extends('layouts.app')

@section('content')
@php
    $shippingPrices = $shippingOptions->mapWithKeys(fn ($s) => [(string) $s->id => (float) $s->price]);
    $selectedShipping = old('shipping_id', $defaultShippingId);
@endphp

<div
    class="bg-brand-light py-10"
    x-data="{
        shippingId: '{{ $selectedShipping }}',
        shippingPrices: {{ Js::from($shippingPrices) }},
        netSubtotal: {{ $totals['net_subtotal_ttd'] }},
        get shippingCost() {
            return Number(this.shippingPrices[String(this.shippingId)] ?? 0);
        },
        get grandTotal() {
            return this.netSubtotal + this.shippingCost;
        }
    }"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-brand-purple">Trinidad &amp; Tobago Secure Checkout</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-dark mt-1">Delivery, Shipping &amp; Payment</h1>
            </div>
            <a href="{{ route('cart.index') }}" class="text-sm font-semibold text-brand-blue hover:text-brand-purple no-underline">
                &larr; Back to Shopping Cart
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-6 bg-red-50 border border-red-300 text-red-800 rounded-xl p-4 text-sm">
                <p class="font-bold mb-1">Please correct the following details:</p>
                <ul class="list-disc pl-5 space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('checkout.process') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            @csrf

            <!-- Left Column: Delivery, Shipping & Payment -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Delivery Details -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                    <h2 class="text-lg font-extrabold text-brand-dark mb-4">1. Trinidad &amp; Tobago Delivery Details</h2>
                    <div class="space-y-4">
                        <div>
                            <label for="delivery_address" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Street Address / Apartment</label>
                            <input
                                type="text"
                                name="delivery_address"
                                id="delivery_address"
                                value="{{ old('delivery_address') }}"
                                required
                                placeholder="e.g. 42 Ariapita Avenue, Woodbrook"
                                class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple"
                            >
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="delivery_city" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">City / Borough</label>
                                <select
                                    name="delivery_city"
                                    id="delivery_city"
                                    required
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple"
                                >
                                    <option value="">Select City / Borough</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city }}" @selected(old('delivery_city') === $city)>{{ $city }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="contact_phone" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Local Contact Phone</label>
                                <input
                                    type="text"
                                    name="contact_phone"
                                    id="contact_phone"
                                    value="{{ old('contact_phone') }}"
                                    required
                                    placeholder="+1 868-555-0199"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple"
                                >
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Shipping Options (IDs 1: Standard, 2: Express, 3: Free Express) -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-extrabold text-brand-dark">2. Local Courier Shipping</h2>
                        @if ($qualifiesFreeExpress)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-800">Free Express Unlocked</span>
                        @endif
                    </div>

                    <div class="space-y-3">
                        @foreach ($shippingOptions as $option)
                            <label
                                class="flex items-center justify-between p-4 rounded-xl border cursor-pointer transition"
                                :class="String(shippingId) === '{{ $option->id }}' ? 'border-brand-purple bg-purple-50/60 ring-1 ring-brand-purple' : 'border-gray-200 hover:border-gray-300'"
                            >
                                <div class="flex items-center gap-3">
                                    <input
                                        type="radio"
                                        name="shipping_id"
                                        value="{{ $option->id }}"
                                        x-model="shippingId"
                                        class="text-brand-purple focus:ring-brand-purple"
                                        required
                                    >
                                    <div>
                                        <span class="text-sm font-bold text-brand-dark block">{{ $option->title }}</span>
                                        <span class="text-xs text-gray-500">Estimated delivery: {{ $option->days }} business {{ $option->days === 1 ? 'day' : 'days' }} across Trinidad &amp; Tobago</span>
                                    </div>
                                </div>
                                <span class="text-sm font-extrabold {{ (float) $option->price <= 0 ? 'text-green-700' : 'text-brand-dark' }}">
                                    {{ (float) $option->price <= 0 ? 'FREE' : 'TT$'.number_format((float) $option->price, 2) }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Payment Method (Stripe) -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                    <h2 class="text-lg font-extrabold text-brand-dark mb-4">3. Payment</h2>

                    <div class="flex items-start gap-3 p-4 rounded-xl border border-brand-purple bg-purple-50/60">
                        <div class="px-2.5 py-1 rounded-md bg-brand-purple text-white text-xs font-bold uppercase shrink-0">Stripe</div>
                        <div>
                            <span class="text-sm font-bold text-brand-dark block">Secure Card Checkout with Stripe</span>
                            <span class="text-xs text-gray-600">You will be redirected to Stripe's hosted checkout page to complete payment securely. Your order, VIP discount, and loyalty XP are finalized automatically upon confirmation.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Order Summary -->
            <div class="lg:col-span-5">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sticky top-6">
                    <h2 class="text-lg font-extrabold text-brand-dark pb-4 border-b border-gray-100">Order Summary</h2>

                    <div class="mt-4 divide-y divide-gray-100">
                        @foreach ($cartItems as $item)
                            <div class="py-3 flex items-start justify-between gap-3 text-sm">
                                <div>
                                    <p class="font-bold text-brand-dark">{{ $item->product?->model_name ?? $item->product?->title }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ $item->firmwareVariant ? $item->firmwareVariant->rom_type.' ROM' : 'Global ROM' }} &bull; Qty {{ $item->quantity }}
                                    </p>
                                </div>
                                <span class="font-semibold text-brand-dark shrink-0">TT${{ number_format($item->getSubtotalTtd(), 2) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <dl class="mt-4 pt-4 border-t border-gray-200 space-y-2.5 text-sm">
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
                            <dt class="text-gray-600">Courier Shipping</dt>
                            <dd class="font-semibold text-brand-dark" x-text="shippingCost <= 0 ? 'FREE' : 'TT$' + shippingCost.toFixed(2)"></dd>
                        </div>
                        <div class="pt-3 border-t border-gray-200 flex justify-between items-baseline">
                            <dt class="text-base font-bold text-brand-dark">Total Due (TTD)</dt>
                            <dd class="text-2xl font-extrabold text-brand-dark">
                                TT$<span x-text="grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5 p-3.5 rounded-xl bg-purple-50 border border-purple-200 flex items-center justify-between text-xs text-brand-purple">
                        <span class="font-semibold">Loyalty XP Earned on Completion</span>
                        <span class="font-mono font-bold">+{{ $totals['estimated_xp'] }} XP</span>
                    </div>

                    <button type="submit" class="mt-6 w-full py-3.5 px-6 rounded-xl bg-brand-purple hover:bg-brand-blue text-white font-semibold text-sm shadow-md transition">
                        Continue to Stripe Payment
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
