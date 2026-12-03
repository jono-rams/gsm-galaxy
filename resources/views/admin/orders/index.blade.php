@extends('layouts.app')

@section('content')
<div class="bg-brand-light py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-dark">Customer Orders ({{ $orders->count() }})</h1>
                <p class="text-sm text-gray-500 mt-1">Review customer purchases and update fulfilment status from Processing to Dispatched and Delivered.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @foreach (['' => 'All', 'Processing' => 'Processing', 'Dispatched' => 'Dispatched', 'Delivered' => 'Delivered'] as $val => $label)
                    <a
                        href="{{ route('admin.orders.index', $val !== '' ? ['status' => $val] : []) }}"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition no-underline {{ $statusFilter === $val ? 'bg-brand-purple text-white' : 'bg-white border border-gray-200 text-gray-700 hover:border-brand-purple' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        @include('admin.partials.nav')

        @if ($orders->isEmpty())
            <div class="bg-white rounded-xl border border-gray-200 p-10 text-center text-sm text-gray-500 shadow-sm">
                No customer orders match the selected status filter.
            </div>
        @else
            <div class="space-y-4">
                @foreach ($orders as $order)
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="text-base font-extrabold text-brand-dark">{{ $order->order_no }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $order->getStatusBadgeClasses() }}">
                                    {{ $order->order_status }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-gray-100 text-gray-700 uppercase">
                                    {{ $order->payment_status }} ({{ $order->payment_provider }})
                                </span>
                            </div>

                            <p class="text-xs text-gray-600">
                                <strong>{{ $order->user?->name ?? 'Customer' }}</strong> ({{ $order->user?->email }})
                                &bull; {{ $order->delivery_address }}, {{ $order->delivery_city }}
                                &bull; {{ $order->contact_phone }}
                            </p>

                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach ($order->order_products as $line)
                                    <span class="px-2.5 py-0.5 rounded bg-brand-light text-xs font-semibold text-brand-dark">
                                        {{ $line->quantity }}&times; {{ $line->product?->model_name ?? $line->product?->title }}
                                        @if ($line->firmwareVariant)
                                            ({{ $line->firmwareVariant->rom_type }})
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 shrink-0 border-t lg:border-t-0 pt-3 lg:pt-0 border-gray-100">
                            <div class="text-left sm:text-right">
                                <span class="block text-xs text-gray-400">Total (TTD)</span>
                                <span class="text-lg font-extrabold text-brand-dark">TT${{ number_format((float) $order->total_ttd, 2) }}</span>
                            </div>

                            <form action="{{ route('admin.orders.status', $order->id) }}" method="POST" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <label for="status-{{ $order->id }}" class="sr-only">Order Status</label>
                                <select name="order_status" id="status-{{ $order->id }}" class="rounded-lg border-gray-300 text-xs font-semibold focus:border-brand-purple focus:ring-brand-purple">
                                    @foreach (['Processing', 'Dispatched', 'Delivered'] as $statusOption)
                                        <option value="{{ $statusOption }}" @selected($order->order_status === $statusOption)>{{ $statusOption }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-3.5 py-2 rounded-lg bg-brand-blue hover:bg-brand-purple text-white text-xs font-semibold transition">
                                    Update
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
