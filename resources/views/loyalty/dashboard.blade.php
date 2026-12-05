@extends('layouts.app')

@section('content')
@php
    $tierBadgeClasses = match ($tierProgress['current_tier']) {
        'Gold' => 'bg-amber-400 text-amber-950 border-amber-300',
        'Silver' => 'bg-slate-200 text-slate-900 border-slate-300',
        default => 'bg-orange-200 text-orange-950 border-orange-300',
    };
@endphp

<div class="bg-brand-light py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- VIP Tier Hero & Progress Bar -->
        <div class="bg-brand-dark text-white rounded-lg border border-gray-800 p-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5 tabular-nums">
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-bold border {{ $tierBadgeClasses }}">
                            {{ $tierProgress['current_tier'] }} VIP Tier
                        </span>
                        <span class="text-xs font-semibold text-gray-300">
                            {{ $tierProgress['xp_points'] }} XP Total &middot; {{ $tierProgress['discount_percent'] }}% Automatic Cart Discount
                        </span>
                    </div>

                    <h1 class="text-2xl font-bold mt-2">
                        Welcome back, {{ $user->name }}
                    </h1>
                    <p class="text-sm text-gray-300 mt-1 max-w-2xl">
                        Earn XP by comparing phones, running the Discovery Wizard, submitting technical reviews, and completing orders to unlock automatic discounts and early-access releases.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3 shrink-0">
                    <a href="{{ route('wizard.index') }}" class="px-4 py-2 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition no-underline">
                        Discovery Wizard (+50 XP)
                    </a>
                    <a href="{{ route('compare.index') }}" class="px-4 py-2 rounded-lg bg-gray-800 hover:bg-gray-700 border border-gray-700 text-white text-sm font-semibold transition no-underline">
                        Compare Specs (+30 XP)
                    </a>
                </div>
            </div>

            <!-- Tier Progress Bar -->
            <div class="mt-5 bg-gray-800 rounded-lg p-4 border border-gray-700 tabular-nums">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-xs font-medium mb-2">
                    @if ($tierProgress['next_tier'])
                        <span>
                            Progress to <strong>{{ $tierProgress['next_tier'] }} VIP</strong>
                            ({{ $tierProgress['next_tier'] === 'Silver' ? '5% Off + Free Express + Early Access' : '10% Off + Priority Access' }})
                        </span>
                        <span class="text-gray-300">
                            {{ $tierProgress['xp_to_next'] }} XP away from {{ $tierProgress['next_tier'] }} ({{ $tierProgress['xp_points'] }} / {{ $tierProgress['next_threshold'] }} XP)
                        </span>
                    @else
                        <span>Maximum Tier Reached — <strong>Gold VIP</strong> (10% Automatic Discount + Free Express + Priority Access)</span>
                        <span class="text-gray-300">{{ $tierProgress['xp_points'] }} XP &middot; 100%</span>
                    @endif
                </div>
                <div class="w-full h-2.5 bg-gray-700 rounded-full overflow-hidden">
                    <div
                        class="h-full bg-brand-purple rounded-full transition-all duration-500"
                        style="width: {{ max(4, $tierProgress['progress_percent']) }}%;"
                    ></div>
                </div>
                <div class="mt-2 flex justify-between text-xs text-gray-400">
                    <span>Bronze (0 XP &middot; 0%)</span>
                    <span>Silver (250 XP &middot; 5%)</span>
                    <span>Gold (600+ XP &middot; 10%)</span>
                </div>
            </div>
        </div>

        <!-- Achievement Badges Grid -->
        <div>
            <div class="mb-4">
                <h2 class="text-xl font-bold text-brand-dark tabular-nums">
                    Your Badges ({{ $unlockedCount }}/{{ count($badges) }} Unlocked)
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($badges as $badge)
                    <div class="rounded-lg p-5 border flex flex-col justify-between transition {{ $badge['unlocked'] ? 'bg-white border-brand-purple/40' : 'bg-gray-50 border-gray-200' }}">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $badge['unlocked'] ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-gray-200 text-gray-600' }}">
                                    {{ $badge['unlocked'] ? 'Unlocked' : 'Locked' }}
                                </span>
                                <span class="text-xs font-semibold tabular-nums {{ $badge['unlocked'] ? 'text-brand-purple' : 'text-gray-500' }}">
                                    {{ $badge['xp_reward'] }}
                                </span>
                            </div>

                            <h3 class="text-base font-bold text-brand-dark">{{ $badge['name'] }}</h3>
                            <p class="text-xs text-gray-600 mt-1.5 leading-relaxed">
                                {{ $badge['unlocked'] ? $badge['description'] : $badge['unlock_instruction'] }}
                            </p>
                        </div>

                        <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between">
                            @if ($badge['unlocked'])
                                <span class="text-xs font-medium text-green-700">{{ $badge['unlocked_at'] }}</span>
                            @else
                                <a href="{{ $badge['action_url'] }}" class="text-xs font-semibold text-brand-blue hover:text-brand-purple no-underline">
                                    {{ $badge['action_label'] }} &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Early-Access VIP Unlocks -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-lg font-bold text-brand-dark">Early-Access &amp; VIP Exclusives</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Priority smartphone allocations reserved for Silver and Gold VIP members.</p>
                </div>
                <span class="px-2.5 py-1 rounded-md text-xs font-semibold border self-start sm:self-auto tabular-nums {{ $tierProgress['has_early_access'] ? 'bg-green-50 border-green-200 text-green-800' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
                    {{ $tierProgress['has_early_access'] ? 'Early Access Unlocked ('.$tierProgress['current_tier'].' VIP)' : 'Requires Silver VIP ('.$tierProgress['xp_to_next'].' XP Needed)' }}
                </span>
            </div>

            @if ($earlyAccessProducts->isEmpty())
                <p class="text-sm text-gray-500">No exclusive or early-access handsets are scheduled right now.</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach ($earlyAccessProducts as $device)
                        <div class="rounded-lg border p-4 flex flex-col sm:flex-row gap-4 {{ $tierProgress['has_early_access'] ? 'border-gray-200 bg-white' : 'border-gray-200 bg-gray-50' }}">
                            <div class="h-24 w-24 shrink-0 bg-brand-light rounded-lg border border-gray-100 flex items-center justify-center p-2 mx-auto sm:mx-0">
                                <img src="{{ $device->getImage() }}" alt="{{ $device->model_name ?? $device->title }}" class="max-h-20 w-auto object-contain {{ $tierProgress['has_early_access'] ? '' : 'opacity-60' }}">
                            </div>
                            <div class="flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-semibold text-brand-blue">{{ $device->brand_name }}</span>
                                        <span class="text-xs font-semibold text-brand-purple">
                                            {{ $device->classification === 'upcoming' ? 'VIP Pre-Order' : 'Exclusive Stock' }}
                                        </span>
                                    </div>
                                    <h3 class="text-base font-bold text-brand-dark mt-1">{{ $device->model_name ?? $device->title }}</h3>
                                    <p class="text-xs text-gray-600 mt-1 line-clamp-2">{{ $device->short_description }}</p>
                                </div>

                                <div class="mt-3 flex items-center justify-between gap-2">
                                    <span class="text-base font-bold text-brand-dark tabular-nums">TT${{ number_format($device->getPrice(), 2) }}</span>
                                    @if ($tierProgress['has_early_access'])
                                        <a href="{{ route('store.details', $device->id) }}" class="px-3.5 py-1.5 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-xs font-semibold transition no-underline">
                                            View VIP Exclusive &rarr;
                                        </a>
                                    @else
                                        <span class="px-3 py-1.5 rounded-lg bg-gray-200 text-gray-600 text-xs font-semibold">
                                            Locked (Silver+ VIP)
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Technical Review Form & Chronological XP Activity Log -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div id="technical-review-form" class="lg:col-span-5 bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-lg font-bold text-brand-dark">Submit a Technical Review</h2>
                    <span class="px-2.5 py-0.5 rounded-md bg-purple-50 text-brand-purple border border-purple-200 text-xs font-semibold tabular-nums">+75 XP</span>
                </div>

                @if ($errors->any())
                    <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-xs">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('loyalty.reviews.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="product_id" class="block text-xs font-medium text-gray-700 mb-1">Smartphone Model</label>
                        <select name="product_id" id="product_id" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="">Select a smartphone...</option>
                            @foreach ($reviewableProducts as $device)
                                <option value="{{ $device->id }}" @selected(old('product_id') == $device->id)>
                                    {{ $device->brand_name }} — {{ $device->model_name ?? $device->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="rating" class="block text-xs font-medium text-gray-700 mb-1">Overall Technical Rating</label>
                        <select name="rating" id="rating" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="5" @selected(old('rating', 5) == 5)>5 / 5 — Outstanding Hardware &amp; Band 4 Reception</option>
                            <option value="4" @selected(old('rating') == 4)>4 / 5 — Strong Performance &amp; Value</option>
                            <option value="3" @selected(old('rating') == 3)>3 / 5 — Solid Everyday Option</option>
                            <option value="2" @selected(old('rating') == 2)>2 / 5 — Minor Trade-offs</option>
                            <option value="1" @selected(old('rating') == 1)>1 / 5 — Not Recommended</option>
                        </select>
                    </div>

                    <div>
                        <label for="headline" class="block text-xs font-medium text-gray-700 mb-1">Review Headline</label>
                        <input
                            type="text"
                            name="headline"
                            id="headline"
                            value="{{ old('headline') }}"
                            required
                            placeholder="e.g. Excellent Leica OIS camera and Digicel Band 4 signal"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple"
                        >
                    </div>

                    <div>
                        <label for="notes" class="block text-xs font-medium text-gray-700 mb-1">Technical Notes (Camera, Battery, ROM)</label>
                        <textarea
                            name="notes"
                            id="notes"
                            rows="3"
                            required
                            placeholder="Share hands-on notes on low-light OIS video, battery life, IP68 durability, or Global/EEA ROM setup..."
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple"
                        >{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-brand-purple hover:bg-purple-900 text-white text-sm font-semibold transition">
                        Submit Review &amp; Claim +75 XP
                    </button>
                </form>
            </div>

            <!-- Chronological XP Activity Log Table -->
            <div class="lg:col-span-7 bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-brand-dark">XP Activity History</h2>
                    <span class="text-xs font-medium text-gray-500 tabular-nums">{{ $xpLogs->count() }} recent entries</span>
                </div>

                @if ($xpLogs->isEmpty())
                    <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-8 text-center">
                        <p class="text-sm font-semibold text-brand-dark">No XP Activity Logged Yet</p>
                        <p class="text-xs text-gray-500 mt-1">
                            Complete the Discovery Wizard (+50 XP), compare smartphones (+30 XP), or submit a technical review (+75 XP) to start climbing toward Silver VIP.
                        </p>
                    </div>
                @else
                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                                <tr>
                                    <th class="p-3 font-semibold">Activity</th>
                                    <th class="p-3 text-right font-semibold">XP</th>
                                    <th class="p-3 text-right font-semibold">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 tabular-nums">
                                @foreach ($xpLogs as $log)
                                    <tr>
                                        <td class="p-3">
                                            <span class="font-semibold text-brand-dark block">{{ str_replace('_', ' ', ucfirst($log->action_type)) }}</span>
                                            <span class="text-gray-500">{{ $log->description }}</span>
                                        </td>
                                        <td class="p-3 text-right font-bold text-green-700 whitespace-nowrap">+{{ $log->xp_awarded }} XP</td>
                                        <td class="p-3 text-right text-gray-500 whitespace-nowrap">{{ $log->created_at?->format('M j, Y') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
