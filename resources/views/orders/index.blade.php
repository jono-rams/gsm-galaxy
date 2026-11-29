@extends('layouts.app')

@section('content')
<div class="bg-brand-light py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-brand-purple">Order Tracking &amp; History</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-dark mt-1">My GSM Galaxy Orders ({{ $orders->count() }})</h1>
            </div>
            <a href="{{ route('store.index') }}" class="px-4 py-2 rounded-lg bg-brand-purple hover:bg-brand-blue text-white text-sm font-semibold transition no-underline shadow-sm">
                Browse Products
            </a>
        </div>

        @if ($orders->isEmpty())
            <div class="bg-white rounded-2xl border border-gray-200 p-12 text-center shadow-sm">
                <h2 class="text-xl font-extrabold text-brand-dark">No Orders Placed Yet</h2>
                <p class="text-sm text-gray-500 mt-2 max-w-md mx-auto">
                    Once you complete a purchase, your digital receipts, fulfilment status badges, and earned loyalty XP will appear here.
                </p>
                <a href="{{ route('store.index') }}" class="inline-flex items-center mt-6 px-6 py-3 rounded-lg bg-brand-blue hover:bg-brand-purple text-white text-sm font-semibold transition no-underline">
                    Explore Products &rarr;
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($orders as $order)
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h2 class="text-lg font-extrabold text-brand-dark font-mono">{{ $order->order_no }}</h2>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $order->getStatusBadgeClasses() }}">
                                    {{ $order->order_status }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-gray-100 text-gray-700 uppercase">
                                    {{ $order->payment_status }}
                                </span>
                                @if ($order->xp_earned > 0)
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-purple-100 text-brand-purple font-mono">
                                        +{{ $order->xp_earned }} XP
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs text-gray-500">
                                Placed {{ $order->created_at?->format('M j, Y \a\t g:i A') }}
                                &bull; {{ $order->shipping?->title ?? 'Local Delivery' }}
                                &bull; {{ $order->delivery_city }}
                            </p>

                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach ($order->order_products as $line)
                                    <span class="px-2.5 py-1 rounded-lg bg-brand-light text-xs font-semibold text-brand-dark">
                                        {{ $line->quantity }}&times; {{ $line->product?->model_name ?? $line->product?->title }}
                                        @if ($line->firmwareVariant)
                                            <span class="text-brand-blue">({{ $line->firmwareVariant->rom_type }})</span>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex flex-row md:flex-col items-center md:items-end justify-between gap-2 shrink-0 border-t md:border-t-0 pt-3 md:pt-0 border-gray-100">
                            <div class="text-left md:text-right">
                                <span class="block text-xs text-gray-400 uppercase">Total</span>
                                <span class="text-xl font-extrabold text-brand-dark">TT${{ number_format((float) $order->total_ttd, 2) }}</span>
                            </div>
                            <a href="{{ route('orders.show', $order->id) }}" class="px-4 py-2 rounded-lg bg-brand-blue hover:bg-brand-purple text-white text-xs font-semibold transition no-underline">
                                View Printable Receipt &rarr;
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
