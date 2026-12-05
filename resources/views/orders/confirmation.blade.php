@extends('layouts.app')

@section('content')
@php
    $shippingCost = max(0.0, round((float) $order->total_ttd - ((float) $order->subtotal_ttd - (float) $order->discount_ttd), 2));
@endphp

<div class="bg-brand-light py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Action Bar (Hidden on Print) -->
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ route('orders.index') }}" class="text-sm font-semibold text-brand-blue hover:text-brand-purple no-underline">
                &larr; Back to My Orders
            </a>
            <div class="flex items-center gap-3">
                <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-white border border-gray-300 text-brand-dark hover:border-brand-purple text-sm font-semibold transition">
                    Print Digital Receipt
                </button>
                <a href="{{ route('store.index') }}" class="px-4 py-2 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition no-underline">
                    Continue Shopping
                </a>
            </div>
        </div>

        <!-- Printable Digital Receipt Card (CF07) -->
        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden print:border-gray-300">
            <!-- Header Banner -->
            <div class="bg-brand-dark text-white p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-800">
                <div>
                    <p class="text-xs text-gray-300">
                        {{ $isReceiptConfirmation ? 'Order Confirmed — Official Digital Receipt' : 'GSM Galaxy Official Receipt' }}
                    </p>
                    <h1 class="text-2xl font-bold mt-1 tabular-nums">{{ $order->order_no }}</h1>
                    <p class="text-xs text-gray-400 mt-1">
                        Placed on {{ $order->created_at?->format('F j, Y \a\t g:i A') }}
                    </p>
                </div>

                <div class="flex flex-col items-start sm:items-end gap-1.5">
                    <span class="px-3 py-1 rounded-md text-xs font-semibold border {{ $order->getStatusBadgeClasses() }}">
                        Status: {{ $order->order_status }}
                    </span>
                    <span class="text-xs font-medium text-gray-300">
                        Payment: {{ strtoupper($order->payment_status) }} ({{ strtoupper($order->payment_provider) }})
                    </span>
                </div>
            </div>

            <div class="p-6 space-y-6">
                <!-- XP Earned Callout -->
                @if ($order->xp_earned > 0)
                    <div class="p-4 rounded-lg bg-purple-50 border border-purple-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 tabular-nums">
                        <div>
                            <p class="text-sm font-bold text-brand-purple">Loyalty XP Credited!</p>
                            <p class="text-xs text-gray-600">Current account status: <strong>{{ Auth::user()->vip_tier ?? 'Bronze' }} VIP</strong> ({{ Auth::user()->xp_points ?? 0 }} XP total).</p>
                        </div>
                        <span class="px-3 py-1 rounded-md bg-brand-purple text-white text-xs font-semibold self-start sm:self-center">
                            +{{ $order->xp_earned }} XP Earned
                        </span>
                    </div>
                @endif

                <!-- Delivery & Shipping Metadata -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="p-4 rounded-lg bg-gray-50 border border-gray-200">
                        <h2 class="text-xs font-semibold text-gray-500 mb-2">Delivery Destination</h2>
                        <p class="font-bold text-brand-dark">{{ Auth::user()->name }}</p>
                        <p class="text-gray-600 mt-0.5">{{ $order->delivery_address }}</p>
                        <p class="text-gray-600">{{ $order->delivery_city }}, Trinidad &amp; Tobago</p>
                        <p class="text-gray-600 mt-1">Phone: {{ $order->contact_phone }}</p>
                    </div>

                    <div class="p-4 rounded-lg bg-gray-50 border border-gray-200">
                        <h2 class="text-xs font-semibold text-gray-500 mb-2">Fulfilment &amp; Shipping</h2>
                        <p class="font-bold text-brand-dark">{{ $order->shipping?->title ?? 'Standard Local Courier' }}</p>
                        @if ($order->shipping)
                            <p class="text-gray-600 mt-0.5">Estimated transit: {{ $order->shipping->days }} business {{ $order->shipping->days === 1 ? 'day' : 'days' }}</p>
                        @endif
                        <p class="text-gray-500 mt-1 text-xs tabular-nums">Ref: {{ $order->payment_id }}</p>
                    </div>
                </div>

                <!-- Itemized Handsets -->
                <div>
                    <h2 class="text-base font-bold text-brand-dark mb-3">Itemized Smartphones</h2>
                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead class="bg-gray-50 border-b border-gray-200 text-xs text-gray-600">
                                <tr>
                                    <th class="p-3.5 font-semibold">Smartphone &amp; Regional ROM</th>
                                    <th class="p-3.5 text-right font-semibold">Unit Price</th>
                                    <th class="p-3.5 text-center font-semibold">Qty</th>
                                    <th class="p-3.5 text-right font-semibold">Line Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 tabular-nums">
                                @foreach ($order->order_products as $line)
                                    @php
                                        $unit = (float) ($line->unit_price_ttd > 0 ? $line->unit_price_ttd : $line->price);
                                        $lineTotal = $unit * (int) $line->quantity;
                                    @endphp
                                    <tr>
                                        <td class="p-3.5">
                                            <p class="font-semibold text-brand-dark">{{ $line->product?->model_name ?? $line->product?->title ?? 'Unlocked Smartphone' }}</p>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                {{ $line->firmwareVariant ? $line->firmwareVariant->rom_type.' ROM' : 'Global ROM' }}
                                            </p>
                                        </td>
                                        <td class="p-3.5 text-right text-gray-700">TT${{ number_format($unit, 2) }}</td>
                                        <td class="p-3.5 text-center text-gray-700">{{ $line->quantity }}</td>
                                        <td class="p-3.5 text-right font-bold text-brand-dark">TT${{ number_format($lineTotal, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Totals Breakdown -->
                <div class="flex justify-end">
                    <dl class="w-full sm:w-80 space-y-2 text-sm tabular-nums">
                        <div class="flex justify-between">
                            <dt class="text-gray-600">Subtotal</dt>
                            <dd class="font-semibold text-brand-dark">TT${{ number_format((float) $order->subtotal_ttd, 2) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-600">VIP Loyalty Discount</dt>
                            <dd class="font-semibold {{ (float) $order->discount_ttd > 0 ? 'text-green-700' : 'text-gray-500' }}">
                                -TT${{ number_format((float) $order->discount_ttd, 2) }}
                            </dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-600">Courier Shipping</dt>
                            <dd class="font-semibold text-brand-dark">{{ $shippingCost <= 0 ? 'FREE' : 'TT$'.number_format($shippingCost, 2) }}</dd>
                        </div>
                        <div class="pt-3 border-t border-gray-200 flex justify-between items-baseline">
                            <dt class="text-base font-bold text-brand-dark">Total Paid (TTD)</dt>
                            <dd class="text-2xl font-bold text-brand-dark">TT${{ number_format((float) $order->total_ttd, 2) }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
