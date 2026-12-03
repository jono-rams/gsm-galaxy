@extends('layouts.app')

@section('content')
<div class="bg-brand-light py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-dark">Admin Dashboard</h1>
            <p class="text-sm text-gray-500 mt-1">Manage smartphone inventory, regional ROM stock, and customer order fulfilment.</p>
        </div>

        @include('admin.partials.nav')

        <!-- Summary Metrics -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                <p class="text-xs font-semibold text-gray-500">Total Smartphones</p>
                <p class="text-3xl font-extrabold text-brand-dark mt-2">{{ $metrics['total_products'] }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ $metrics['active_products'] }} active on storefront</p>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                <p class="text-xs font-semibold text-gray-500">Total Orders</p>
                <p class="text-3xl font-extrabold text-brand-dark mt-2">{{ $metrics['total_orders'] }}</p>
                <p class="text-xs text-amber-700 font-semibold mt-1">{{ $metrics['processing_orders'] }} awaiting dispatch</p>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                <p class="text-xs font-semibold text-gray-500">Active VIP Users</p>
                <p class="text-3xl font-extrabold text-brand-purple mt-2">{{ $metrics['active_vip_users'] }}</p>
                <p class="text-xs text-gray-500 mt-1">Silver &amp; Gold out of {{ $metrics['total_users'] }} accounts</p>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                <p class="text-xs font-semibold text-gray-500">Paid Revenue (TTD)</p>
                <p class="text-3xl font-extrabold text-green-700 mt-2">TT${{ number_format($metrics['paid_revenue_ttd'], 2) }}</p>
                <p class="text-xs text-gray-500 mt-1">Completed sandbox &amp; Stripe payments</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Recent Orders -->
            <div class="lg:col-span-7 bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-extrabold text-brand-dark">Recent Orders</h2>
                    <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-brand-blue hover:text-brand-purple no-underline">View All Orders &rarr;</a>
                </div>

                @if ($recentOrders->isEmpty())
                    <p class="text-sm text-gray-500">No customer orders have been placed yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-gray-50 border-b border-gray-200 text-gray-500">
                                <tr>
                                    <th class="p-3">Order</th>
                                    <th class="p-3">Customer</th>
                                    <th class="p-3">Status</th>
                                    <th class="p-3 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($recentOrders as $order)
                                    <tr>
                                        <td class="p-3 font-bold text-brand-dark">{{ $order->order_no }}</td>
                                        <td class="p-3 text-gray-600">{{ $order->user?->name ?? 'Customer' }}</td>
                                        <td class="p-3">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $order->getStatusBadgeClasses() }}">
                                                {{ $order->order_status }}
                                            </span>
                                        </td>
                                        <td class="p-3 text-right font-bold text-brand-dark">TT${{ number_format((float) $order->total_ttd, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Low Stock Handsets -->
            <div class="lg:col-span-5 bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-extrabold text-brand-dark">Low Stock Watchlist</h2>
                    <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-brand-blue hover:text-brand-purple no-underline">Manage Inventory &rarr;</a>
                </div>

                @if ($lowStockProducts->isEmpty())
                    <p class="text-sm text-gray-500">All active handsets have healthy stock levels.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($lowStockProducts as $item)
                            <div class="p-3 rounded-lg bg-gray-50 border border-gray-200 flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-bold text-brand-dark">{{ $item->model_name ?? $item->title }}</p>
                                    <p class="text-xs text-gray-500">{{ $item->brand_name }} &bull; {{ $item->firmwareVariants->count() }} ROM variant(s)</p>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $item->stock_quantity <= 3 ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $item->stock_quantity }} left
                                    </span>
                                    <a href="{{ route('admin.products.edit', $item->id) }}" class="text-xs font-semibold text-brand-blue hover:text-brand-purple no-underline">Edit</a>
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
