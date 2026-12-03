<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="flex flex-wrap items-center gap-2">
        <a
            href="{{ route('admin.dashboard') }}"
            class="px-4 py-2 rounded-lg text-sm font-semibold transition no-underline {{ request()->routeIs('admin.dashboard') ? 'bg-brand-purple text-white shadow-sm' : 'bg-brand-light text-brand-dark hover:bg-gray-200' }}"
        >
            Overview
        </a>
        <a
            href="{{ route('admin.products.index') }}"
            class="px-4 py-2 rounded-lg text-sm font-semibold transition no-underline {{ request()->routeIs('admin.products.*') ? 'bg-brand-purple text-white shadow-sm' : 'bg-brand-light text-brand-dark hover:bg-gray-200' }}"
        >
            Inventory &amp; ROMs
        </a>
        <a
            href="{{ route('admin.orders.index') }}"
            class="px-4 py-2 rounded-lg text-sm font-semibold transition no-underline {{ request()->routeIs('admin.orders.*') ? 'bg-brand-purple text-white shadow-sm' : 'bg-brand-light text-brand-dark hover:bg-gray-200' }}"
        >
            Customer Orders
        </a>
    </div>

    <div class="flex items-center gap-3">
        <a href="{{ route('admin.products.create') }}" class="px-4 py-2 rounded-lg bg-brand-blue hover:bg-brand-purple text-white text-xs font-semibold transition no-underline shadow-sm">
            + Add Smartphone
        </a>
        <a href="{{ url('/admin') }}" class="text-xs font-semibold text-gray-500 hover:text-brand-purple no-underline">
            Filament Panel &rarr;
        </a>
    </div>
</div>
