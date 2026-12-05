@extends('layouts.app')

@section('content')
<div class="bg-brand-light py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-brand-dark tabular-nums">My Orders ({{ $orders->count() }})</h1>
                <p class="text-sm text-gray-600 mt-0.5">Track your order status, delivery details, and printable receipts.</p>
            </div>
            <a href="{{ route('store.index') }}" class="px-4 py-2 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition no-underline">
                Browse Products
            </a>
        </div>

        @if ($orders->isEmpty())
            <div class="bg-white rounded-lg border border-gray-200 p-10 text-center">
                <h2 class="text-lg font-bold text-brand-dark">No Orders Placed Yet</h2>
                <p class="text-sm text-gray-600 mt-2 max-w-md mx-auto">
                    Once you complete a purchase, your digital receipts, order status, and earned loyalty XP will appear here.
                </p>
                <a href="{{ route('store.index') }}" class="inline-flex items-center mt-5 px-5 py-2.5 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition no-underline">
                    Browse Products &rarr;
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($orders as $order)
                    <div class="bg-white rounded-lg border border-gray-200 hover:border-gray-300 transition p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h2 class="text-base font-bold text-brand-dark tabular-nums">{{ $order->order_no }}</h2>
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $order->getStatusBadgeClasses() }}">
                                    {{ $order->order_status }}
                                </span>
                                <span class="text-xs font-medium text-gray-500">
                                    Payment: {{ ucfirst($order->payment_status) }}
                                </span>
                                @if ($order->xp_earned > 0)
                                    <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-purple-50 text-brand-purple border border-purple-200 tabular-nums">
                                        +{{ $order->xp_earned }} XP
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs text-gray-500">
                                Placed {{ $order->created_at?->format('M j, Y \a\t g:i A') }}
                                &middot; {{ $order->shipping?->title ?? 'Local Delivery' }}
                                &middot; {{ $order->delivery_city }}
                            </p>

                            <p class="text-xs text-gray-700 pt-0.5">
                                @foreach ($order->order_products as $line)
                                    <span class="font-medium">{{ $line->quantity }}&times; {{ $line->product?->model_name ?? $line->product?->title }}@if ($line->firmwareVariant) ({{ $line->firmwareVariant->rom_type }})@endif</span>@if (! $loop->last) &middot; @endif
                                @endforeach
                            </p>
                        </div>

                        <div class="flex flex-row md:flex-col items-center md:items-end justify-between gap-2 shrink-0 border-t md:border-t-0 pt-3 md:pt-0 border-gray-100">
                            <div class="text-left md:text-right tabular-nums">
                                <span class="block text-xs text-gray-500">Total</span>
                                <span class="text-lg font-bold text-brand-dark">TT${{ number_format((float) $order->total_ttd, 2) }}</span>
                            </div>
                            <a href="{{ route('orders.show', $order->id) }}" class="px-4 py-2 rounded-lg bg-white hover:bg-gray-50 border border-gray-300 text-brand-blue hover:border-brand-purple text-xs font-semibold transition no-underline">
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
