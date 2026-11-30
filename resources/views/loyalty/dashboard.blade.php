@extends('layouts.app')

@section('content')
@php
    $tierBadgeClasses = match ($tierProgress['current_tier']) {
        'Gold' => 'bg-amber-400 text-amber-950 border-amber-300',
        'Silver' => 'bg-slate-200 text-slate-900 border-slate-300',
        default => 'bg-orange-200 text-orange-950 border-orange-300',
    };
@endphp

<div class="bg-brand-light py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <!-- VIP Tier Hero & Progress Bar (AF02, AF06) -->
        <div class="bg-gradient-to-r from-brand-purple to-brand-blue text-white rounded-2xl shadow-lg p-6 sm:p-8">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider border {{ $tierBadgeClasses }}">
                            {{ $tierProgress['current_tier'] }} VIP Tier
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/15 border border-white/25 font-mono">
                            {{ $tierProgress['xp_points'] }} XP Total
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/15 border border-white/25">
                            {{ $tierProgress['discount_percent'] }}% Automatic Cart Discount
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold mt-3">
                        Welcome back, {{ $user->name }}
                    </h1>
                    <p class="text-sm text-purple-100 mt-1 max-w-2xl">
                        Earn XP by comparing phones, running the Discovery Wizard, submitting technical reviews, and completing orders to unlock automatic discounts and early-access releases.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3 shrink-0">
                    <a href="{{ route('wizard.index') }}" class="px-4 py-2.5 rounded-lg bg-white text-brand-purple hover:bg-gray-100 text-sm font-bold transition no-underline shadow-sm">
                        Discovery Wizard (+50 XP)
                    </a>
                    <a href="{{ route('compare.index') }}" class="px-4 py-2.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/30 text-white text-sm font-semibold transition no-underline">
                        Compare Specs (+30 XP)
                    </a>
                </div>
            </div>

            <!-- Tier Progress Bar -->
            <div class="mt-6 bg-white/10 rounded-xl p-4 border border-white/20">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-xs font-semibold mb-2">
                    @if ($tierProgress['next_tier'])
                        <span>
                            Progress to <strong>{{ $tierProgress['next_tier'] }} VIP</strong>
                            ({{ $tierProgress['next_tier'] === 'Silver' ? '5% Off + Free Express + Early Access' : '10% Off + Priority Access' }})
                        </span>
                        <span class="font-mono">
                            {{ $tierProgress['xp_to_next'] }} XP away from {{ $tierProgress['next_tier'] }} ({{ $tierProgress['xp_points'] }} / {{ $tierProgress['next_threshold'] }} XP)
                        </span>
                    @else
                        <span>Maximum Tier Reached — <strong>Gold VIP</strong> (10% Automatic Discount + Free Express + Priority Access)</span>
                        <span class="font-mono">{{ $tierProgress['xp_points'] }} XP &bull; 100%</span>
                    @endif
                </div>
                <div class="w-full h-3 bg-white/20 rounded-full overflow-hidden">
                    <div
                        class="h-full bg-amber-300 rounded-full transition-all duration-500"
                        style="width: {{ max(4, $tierProgress['progress_percent']) }}%;"
                    ></div>
                </div>
                <div class="mt-2 flex justify-between text-[11px] text-purple-100 font-mono">
                    <span>Bronze (0 XP &bull; 0%)</span>
                    <span>Silver (250 XP &bull; 5%)</span>
                    <span>Gold (600+ XP &bull; 10%)</span>
                </div>
            </div>
        </div>

        <!-- Achievement Badges Grid (AF05) -->
        <div>
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2 mb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-purple">Achievements</span>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-brand-dark">
                        Your Badges ({{ $unlockedCount }}/{{ count($badges) }} Unlocked)
                    </h2>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach ($badges as $badge)
                    <div class="rounded-2xl p-5 border flex flex-col justify-between transition {{ $badge['unlocked'] ? 'bg-white border-brand-purple/40 shadow-md ring-1 ring-brand-purple/10' : 'bg-gray-50 border-gray-200 opacity-85' }}">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $badge['unlocked'] ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600' }}">
                                    {{ $badge['unlocked'] ? 'Unlocked' : 'Locked' }}
                                </span>
                                <span class="text-xs font-mono font-bold {{ $badge['unlocked'] ? 'text-brand-purple' : 'text-gray-500' }}">
                                    {{ $badge['xp_reward'] }}
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold text-brand-dark">{{ $badge['name'] }}</h3>
                            <p class="text-xs text-gray-600 mt-1.5 leading-relaxed">
                                {{ $badge['unlocked'] ? $badge['description'] : $badge['unlock_instruction'] }}
                            </p>
                        </div>

                        <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between">
                            @if ($badge['unlocked'])
                                <span class="text-[11px] font-semibold text-green-700">{{ $badge['unlocked_at'] }}</span>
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

        <!-- Early-Access VIP Unlocks (AF06) -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-purple">VIP Exclusive Perks</span>
                    <h2 class="text-xl font-extrabold text-brand-dark mt-0.5">Early-Access &amp; VIP Exclusives</h2>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold self-start sm:self-auto {{ $tierProgress['has_early_access'] ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $tierProgress['has_early_access'] ? 'Early Access Unlocked ('.$tierProgress['current_tier'].' VIP)' : 'Requires Silver VIP ('.$tierProgress['xp_to_next'].' XP Needed)' }}
                </span>
            </div>

            @if ($earlyAccessProducts->isEmpty())
                <p class="text-sm text-gray-500">No exclusive or early-access handsets are scheduled right now.</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach ($earlyAccessProducts as $device)
                        <div class="rounded-xl border p-5 flex flex-col sm:flex-row gap-4 {{ $tierProgress['has_early_access'] ? 'border-purple-200 bg-purple-50/30' : 'border-gray-200 bg-gray-50/70' }}">
                            <div class="h-28 w-28 shrink-0 bg-white rounded-lg border border-gray-100 flex items-center justify-center p-2 mx-auto sm:mx-0">
                                <img src="{{ $device->getImage() }}" alt="{{ $device->model_name ?? $device->title }}" class="max-h-24 w-auto object-contain {{ $tierProgress['has_early_access'] ? '' : 'opacity-60' }}">
                            </div>
                            <div class="flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-semibold uppercase text-brand-accent">{{ $device->brand_name }}</span>
                                        <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase {{ $device->classification === 'upcoming' ? 'bg-brand-purple text-white' : 'bg-blue-100 text-brand-blue' }}">
                                            {{ $device->classification === 'upcoming' ? 'VIP Pre-Order' : 'Exclusive Stock' }}
                                        </span>
                                    </div>
                                    <h3 class="text-base font-bold text-brand-dark mt-1">{{ $device->model_name ?? $device->title }}</h3>
                                    <p class="text-xs text-gray-600 mt-1 line-clamp-2">{{ $device->short_description }}</p>
                                </div>

                                <div class="mt-4 flex items-center justify-between gap-2">
                                    <span class="text-lg font-extrabold text-brand-dark">TT${{ number_format($device->getPrice(), 2) }}</span>
                                    @if ($tierProgress['has_early_access'])
                                        <a href="{{ route('store.details', $device->id) }}" class="px-4 py-2 rounded-lg bg-brand-purple hover:bg-brand-blue text-white text-xs font-semibold transition no-underline">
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
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Quick Technical Review Form (+75 XP -> Verified Critic Badge) -->
            <div id="technical-review-form" class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-purple">Earn +75 XP</span>
                        <h2 class="text-lg font-extrabold text-brand-dark">Submit a Technical Device Review</h2>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-purple-100 text-brand-purple font-mono text-xs font-bold">+75 XP</span>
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
                        <label for="product_id" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Smartphone Model</label>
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
                        <label for="rating" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Overall Technical Rating</label>
                        <select name="rating" id="rating" required class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple">
                            <option value="5" @selected(old('rating', 5) == 5)>5 / 5 — Outstanding Hardware &amp; Band 4 Reception</option>
                            <option value="4" @selected(old('rating') == 4)>4 / 5 — Strong Performance &amp; Value</option>
                            <option value="3" @selected(old('rating') == 3)>3 / 5 — Solid Everyday Option</option>
                            <option value="2" @selected(old('rating') == 2)>2 / 5 — Minor Trade-offs</option>
                            <option value="1" @selected(old('rating') == 1)>1 / 5 — Not Recommended</option>
                        </select>
                    </div>

                    <div>
                        <label for="headline" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Review Headline</label>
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
                        <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Technical Notes (Camera, Battery, ROM)</label>
                        <textarea
                            name="notes"
                            id="notes"
                            rows="3"
                            required
                            placeholder="Share hands-on notes on low-light OIS video, battery life, IP68 durability, or Global/EEA ROM setup..."
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-purple focus:ring-brand-purple"
                        >{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit" class="w-full py-3 px-4 rounded-xl bg-brand-purple hover:bg-brand-blue text-white text-sm font-semibold transition shadow-sm">
                        Submit Review &amp; Claim +75 XP
                    </button>
                </form>
            </div>

            <!-- Chronological XP Activity Log Table -->
            <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-purple">Activity</span>
                        <h2 class="text-lg font-extrabold text-brand-dark">XP Activity History</h2>
                    </div>
                    <span class="text-xs font-mono font-semibold text-gray-500">{{ $xpLogs->count() }} recent entries</span>
                </div>

                @if ($xpLogs->isEmpty())
                    <div class="rounded-xl border border-dashed border-gray-300 bg-brand-light/40 p-8 text-center">
                        <p class="text-sm font-semibold text-brand-dark">No XP Activity Logged Yet</p>
                        <p class="text-xs text-gray-500 mt-1">
                            Complete the Discovery Wizard (+50 XP), compare smartphones (+30 XP), or submit a technical review (+75 XP) to start climbing toward Silver VIP!
                        </p>
                    </div>
                @else
                    <div class="overflow-x-auto border border-gray-200 rounded-xl">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-gray-50 border-b border-gray-200 uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="p-3">Activity</th>
                                    <th class="p-3 text-right">XP</th>
                                    <th class="p-3 text-right">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($xpLogs as $log)
                                    <tr>
                                        <td class="p-3">
                                            <span class="font-bold text-brand-dark block">{{ str_replace('_', ' ', ucfirst($log->action_type)) }}</span>
                                            <span class="text-gray-500">{{ $log->description }}</span>
                                        </td>
                                        <td class="p-3 text-right font-mono font-bold text-green-700 whitespace-nowrap">+{{ $log->xp_awarded }} XP</td>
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
