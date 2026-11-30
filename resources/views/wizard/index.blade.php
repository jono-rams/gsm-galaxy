@extends('layouts.app')

@section('content')
<div
    class="bg-brand-light py-10"
    x-data="{
        step: {{ $recommendations !== null ? 3 : 1 }},
        intent: '{{ old('intent', $preferences['intent'] ?? 'videography') }}',
        priorityCamera: {{ (int) old('priority_camera', $preferences['priority_camera'] ?? 5) }},
        priorityDurability: {{ (int) old('priority_durability', $preferences['priority_durability'] ?? 4) }},
        priorityGaming: {{ (int) old('priority_gaming', $preferences['priority_gaming'] ?? 3) }},
        priorityBattery: {{ (int) old('priority_battery', $preferences['priority_battery'] ?? 4) }},
        maxBudget: {{ (int) old('max_budget_ttd', $preferences['max_budget_ttd'] ?? 5500) }},
        romPreference: '{{ old('rom_preference', $preferences['rom_preference'] ?? 'verified_only') }}'
    }"
>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="bg-gradient-to-r from-brand-purple to-brand-blue text-white rounded-2xl p-6 sm:p-8 shadow-md mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/20">
                    Guided AI Discovery Wizard
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold mt-2">
                    Find Your Ideal Smartphone in 3 Steps
                </h1>
                <p class="text-sm text-purple-100 mt-1 max-w-2xl">
                    Tell us how you use your phone in Trinidad &amp; Tobago and we will rank devices with a transparent Smart Match Score and local Digicel/Bmobile AWS Band 4 verification.
                </p>
            </div>
            @if ($scoringContext['mode'] !== 'island_baseline')
                <form action="{{ route('wizard.reset') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-lg bg-white/15 hover:bg-white/25 border border-white/30 text-white text-xs font-semibold transition">
                        Reset Personalization
                    </button>
                </form>
            @endif
        </div>

        <!-- XP Awarded Banner -->
        @if ($xpJustAwarded > 0)
            <div class="mb-6 bg-green-50 border border-green-300 text-green-900 rounded-xl p-4 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="px-2.5 py-1 rounded-lg bg-green-600 text-white font-mono text-xs font-bold">+{{ $xpJustAwarded }} XP</span>
                    <div>
                        <p class="text-sm font-bold">Discovery Wizard Reward Claimed!</p>
                        <p class="text-xs text-green-800">You earned +{{ $xpJustAwarded }} XP toward your next VIP tier ({{ Auth::user()->vip_tier }} VIP &bull; {{ Auth::user()->xp_points }} XP).</p>
                    </div>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 bg-red-50 border border-red-300 text-red-800 rounded-xl p-4 text-sm">
                <p class="font-bold mb-1">Please check your selections:</p>
                <ul class="list-disc pl-5 text-xs space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Interactive 3-Step Form (Shown only before generating picks) -->
        @if ($recommendations === null)
            @if (! empty($hasSavedPreferences))
                <div class="mb-6 bg-purple-50 border border-purple-200 text-brand-purple rounded-xl px-4 py-3 text-xs font-semibold flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <span>You already have personalized Discovery Wizard picks saved in this session.</span>
                    <a href="{{ route('wizard.results') }}" class="underline font-bold text-brand-purple hover:text-brand-blue no-underline">
                        View My Current Top Picks &rarr;
                    </a>
                </div>
            @endif

            <form action="{{ route('wizard.recommend') }}" method="POST" class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden mb-10">
            @csrf

            <!-- Stepper Bar -->
            <div class="bg-gray-50 border-b border-gray-200 px-6 py-4 grid grid-cols-3 gap-3 text-xs font-semibold">
                <button type="button" @click="step = 1" class="flex items-center gap-2 text-left transition" :class="step === 1 ? 'text-brand-purple font-bold' : 'text-gray-500'">
                    <span class="h-6 w-6 rounded-full inline-flex items-center justify-center text-xs font-bold shrink-0" :class="step >= 1 ? 'bg-brand-purple text-white' : 'bg-gray-200 text-gray-600'">1</span>
                    <span>Primary Goal</span>
                </button>
                <button type="button" @click="step = 2" class="flex items-center gap-2 text-left transition" :class="step === 2 ? 'text-brand-purple font-bold' : 'text-gray-500'">
                    <span class="h-6 w-6 rounded-full inline-flex items-center justify-center text-xs font-bold shrink-0" :class="step >= 2 ? 'bg-brand-purple text-white' : 'bg-gray-200 text-gray-600'">2</span>
                    <span>Hardware Priorities</span>
                </button>
                <button type="button" @click="step = 3" class="flex items-center gap-2 text-left transition" :class="step === 3 ? 'text-brand-purple font-bold' : 'text-gray-500'">
                    <span class="h-6 w-6 rounded-full inline-flex items-center justify-center text-xs font-bold shrink-0" :class="step >= 3 ? 'bg-brand-purple text-white' : 'bg-gray-200 text-gray-600'">3</span>
                    <span>Budget &amp; ROM</span>
                </button>
            </div>

            <div class="p-6 sm:p-8">
                <!-- Step 1: Lifestyle Intent -->
                <div x-show="step === 1" class="space-y-5">
                    <div>
                        <h2 class="text-xl font-extrabold text-brand-dark">Step 1: What matters most in your daily phone use?</h2>
                        <p class="text-sm text-gray-500 mt-1">Choose the profile that best matches how you plan to use your smartphone.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @php
                            $intents = [
                                'videography' => ['title' => 'Mobile Videography & Content Creation', 'desc' => 'Prioritizes 50MP+ OIS optics, low-light stabilization, and crisp sunlight dynamic range.'],
                                'gaming' => ['title' => 'Heavy Mobile Gaming (120Hz–165Hz)', 'desc' => 'Prioritizes ultra-smooth refresh rates, flagship Snapdragon/Dimensity silicon, and 12GB–16GB RAM.'],
                                'durability' => ['title' => 'Two-Day Battery & Water Resistance', 'desc' => 'Prioritizes IP68 water/dust protection for tropical humidity and 5000mAh+ endurance.'],
                                'balanced' => ['title' => 'Balanced All-Rounder Flagship', 'desc' => 'Balanced Trinidad & Tobago scoring across camera, IP rating, battery, display, and TTD value.'],
                            ];
                        @endphp

                        @foreach ($intents as $key => $info)
                            <label
                                class="p-4 rounded-xl border-2 cursor-pointer transition flex flex-col justify-between"
                                :class="intent === '{{ $key }}' ? 'border-brand-purple bg-purple-50/70' : 'border-gray-200 hover:border-gray-300'"
                            >
                                <div class="flex items-start gap-3">
                                    <input type="radio" name="intent" value="{{ $key }}" x-model="intent" class="mt-1 text-brand-purple focus:ring-brand-purple" required>
                                    <div>
                                        <span class="text-sm font-bold text-brand-dark block">{{ $info['title'] }}</span>
                                        <span class="text-xs text-gray-600 mt-1 block leading-relaxed">{{ $info['desc'] }}</span>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <div class="pt-4 flex justify-end">
                        <button type="button" @click="step = 2" class="px-6 py-2.5 rounded-lg bg-brand-purple hover:bg-brand-blue text-white text-sm font-semibold transition shadow-sm">
                            Next: Hardware Priorities &rarr;
                        </button>
                    </div>
                </div>

                <!-- Step 2: Hardware Priorities -->
                <div x-show="step === 2" style="display: none;" class="space-y-6">
                    <div>
                        <h2 class="text-xl font-extrabold text-brand-dark">Step 2: Tune Your Hardware Priorities</h2>
                        <p class="text-sm text-gray-500 mt-1">Slide each priority from 1 (Low) to 5 (Essential) and set any must-have specs.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                            <div class="flex justify-between text-xs font-bold text-brand-dark mb-2">
                                <label for="priority_camera">Camera Quality &amp; OIS</label>
                                <span class="font-mono text-brand-purple" x-text="priorityCamera + ' / 5'"></span>
                            </div>
                            <input type="range" id="priority_camera" name="priority_camera" min="1" max="5" x-model.number="priorityCamera" class="w-full accent-brand-purple">
                        </div>

                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                            <div class="flex justify-between text-xs font-bold text-brand-dark mb-2">
                                <label for="priority_durability">IP Rating &amp; Water Resistance</label>
                                <span class="font-mono text-brand-purple" x-text="priorityDurability + ' / 5'"></span>
                            </div>
                            <input type="range" id="priority_durability" name="priority_durability" min="1" max="5" x-model.number="priorityDurability" class="w-full accent-brand-purple">
                        </div>

                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                            <div class="flex justify-between text-xs font-bold text-brand-dark mb-2">
                                <label for="priority_gaming">Gaming &amp; Refresh Rate</label>
                                <span class="font-mono text-brand-purple" x-text="priorityGaming + ' / 5'"></span>
                            </div>
                            <input type="range" id="priority_gaming" name="priority_gaming" min="1" max="5" x-model.number="priorityGaming" class="w-full accent-brand-purple">
                        </div>

                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                            <div class="flex justify-between text-xs font-bold text-brand-dark mb-2">
                                <label for="priority_battery">Battery Capacity</label>
                                <span class="font-mono text-brand-purple" x-text="priorityBattery + ' / 5'"></span>
                            </div>
                            <input type="range" id="priority_battery" name="priority_battery" min="1" max="5" x-model.number="priorityBattery" class="w-full accent-brand-purple">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-2">
                        <label class="flex items-center gap-2 p-3 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 cursor-pointer">
                            <input type="checkbox" name="require_ois" value="1" @checked(old('require_ois', $preferences['require_ois'] ?? false)) class="rounded border-gray-300 text-brand-purple focus:ring-brand-purple">
                            <span>Require Camera OIS</span>
                        </label>

                        <label class="flex items-center gap-2 p-3 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 cursor-pointer">
                            <input type="checkbox" name="require_ip68" value="1" @checked(old('require_ip68', $preferences['require_ip68'] ?? false)) class="rounded border-gray-300 text-brand-purple focus:ring-brand-purple">
                            <span>Require IP68 Rating</span>
                        </label>

                        <div>
                            <label for="min_refresh_hz" class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Refresh Rate</label>
                            <select name="min_refresh_hz" id="min_refresh_hz" class="w-full rounded-lg border-gray-300 text-xs focus:border-brand-purple focus:ring-brand-purple">
                                <option value="">Any Refresh Rate</option>
                                <option value="60" @selected(old('min_refresh_hz', $preferences['min_refresh_hz'] ?? '') == 60)>60Hz+</option>
                                <option value="120" @selected(old('min_refresh_hz', $preferences['min_refresh_hz'] ?? '') == 120)>120Hz+</option>
                                <option value="144" @selected(old('min_refresh_hz', $preferences['min_refresh_hz'] ?? '') == 144)>144Hz+</option>
                                <option value="165" @selected(old('min_refresh_hz', $preferences['min_refresh_hz'] ?? '') == 165)>165Hz</option>
                            </select>
                        </div>

                        <div>
                            <label for="min_storage_gb" class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Minimum Storage</label>
                            <select name="min_storage_gb" id="min_storage_gb" class="w-full rounded-lg border-gray-300 text-xs focus:border-brand-purple focus:ring-brand-purple">
                                <option value="">Any Storage</option>
                                <option value="128" @selected(old('min_storage_gb', $preferences['min_storage_gb'] ?? '') == 128)>128GB+</option>
                                <option value="256" @selected(old('min_storage_gb', $preferences['min_storage_gb'] ?? '') == 256)>256GB+</option>
                                <option value="512" @selected(old('min_storage_gb', $preferences['min_storage_gb'] ?? '') == 512)>512GB</option>
                            </select>
                        </div>
                    </div>

                    <div class="pt-4 flex justify-between">
                        <button type="button" @click="step = 1" class="px-5 py-2.5 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-semibold transition">
                            &larr; Back
                        </button>
                        <button type="button" @click="step = 3" class="px-6 py-2.5 rounded-lg bg-brand-purple hover:bg-brand-blue text-white text-sm font-semibold transition shadow-sm">
                            Next: Budget &amp; ROM &rarr;
                        </button>
                    </div>
                </div>

                <!-- Step 3: Budget & Regional Firmware -->
                <div x-show="step === 3" style="display: none;" class="space-y-6">
                    <div>
                        <h2 class="text-xl font-extrabold text-brand-dark">Step 3: Budget Ceiling (TTD) &amp; Regional Firmware</h2>
                        <p class="text-sm text-gray-500 mt-1">Set your maximum spend in Trinidad &amp; Tobago Dollars and regional ROM compatibility preference.</p>
                    </div>

                    <div class="p-5 rounded-xl bg-gray-50 border border-gray-200">
                        <div class="flex items-center justify-between mb-2">
                            <label for="max_budget_ttd" class="text-sm font-bold text-brand-dark">Maximum Budget (TTD)</label>
                            <span class="text-2xl font-extrabold text-brand-purple">TT$<span x-text="Number(maxBudget).toLocaleString()"></span></span>
                        </div>
                        <input type="range" id="max_budget_ttd" name="max_budget_ttd" min="2500" max="8500" step="100" x-model.number="maxBudget" class="w-full accent-brand-purple">
                        <div class="flex justify-between text-[11px] font-mono text-gray-500 mt-1">
                            <span>TT$2,500</span>
                            <span>TT$5,500</span>
                            <span>TT$8,500</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label
                            class="p-4 rounded-xl border-2 cursor-pointer transition"
                            :class="romPreference === 'verified_only' ? 'border-brand-purple bg-purple-50/70' : 'border-gray-200 hover:border-gray-300'"
                        >
                            <div class="flex items-start gap-3">
                                <input type="radio" name="rom_preference" value="verified_only" x-model="romPreference" class="mt-1 text-brand-purple focus:ring-brand-purple" required>
                                <div>
                                    <span class="text-sm font-bold text-brand-dark block">Verified Global / EEA ROM Only</span>
                                    <span class="text-xs text-gray-600 mt-1 block">Guarantees AWS Band 4 LTE for Digicel &amp; Bmobile plus pre-installed Google Play Services.</span>
                                </div>
                            </div>
                        </label>

                        <label
                            class="p-4 rounded-xl border-2 cursor-pointer transition"
                            :class="romPreference === 'all_roms' ? 'border-brand-purple bg-purple-50/70' : 'border-gray-200 hover:border-gray-300'"
                        >
                            <div class="flex items-start gap-3">
                                <input type="radio" name="rom_preference" value="all_roms" x-model="romPreference" class="mt-1 text-brand-purple focus:ring-brand-purple" required>
                                <div>
                                    <span class="text-sm font-bold text-brand-dark block">Show All ROMs (Including CN)</span>
                                    <span class="text-xs text-gray-600 mt-1 block">Includes lower-cost Chinese ROM imports with compatibility warnings on the handset page.</span>
                                </div>
                            </div>
                        </label>
                    </div>

                    <div class="pt-4 flex flex-col sm:flex-row justify-between gap-3">
                        <button type="button" @click="step = 2" class="px-5 py-2.5 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-semibold transition">
                            &larr; Back
                        </button>
                        <button type="submit" class="px-8 py-3 rounded-xl bg-brand-purple hover:bg-brand-blue text-white text-sm font-bold transition shadow-md">
                            Generate My Top Picks (+50 XP)
                        </button>
                    </div>
                </div>
            </div>
        </form>
        @else
            <!-- Ranked Recommendations Output -->
            <div>
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-purple">{{ $scoringContext['mode_label'] }}</span>
                        <h2 class="text-2xl font-extrabold text-brand-dark mt-0.5">Top Picks for You</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('wizard.index') }}" class="px-4 py-2 rounded-lg bg-white border border-gray-300 text-brand-dark hover:border-brand-purple hover:text-brand-purple text-xs font-semibold transition no-underline">
                            Retake Wizard / Adjust Preferences
                        </a>
                        <a href="{{ route('store.index', ['sort' => 'match']) }}" class="text-xs font-semibold text-brand-blue hover:text-brand-purple no-underline">
                            View All Products Ranked for You &rarr;
                        </a>
                    </div>
                </div>

                @if ($usedFallback)
                    <div class="mb-5 p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs font-medium">
                        No single handset matched every strict filter under TT${{ number_format($preferences['max_budget_ttd'], 0) }}. Showing the closest high-scoring alternatives ranked by your priorities.
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach ($recommendations as $rank => $rec)
                        @php
                            $product = $rec['product'];
                        @endphp
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-gray-100 text-brand-dark">
                                        #{{ $rank + 1 }} Recommended
                                    </span>
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-brand-purple text-white shadow-sm">
                                        {{ $rec['score'] }}% Smart Match Score
                                    </span>
                                </div>

                                <div class="flex items-center gap-4">
                                    <div class="h-24 w-24 shrink-0 bg-brand-light/40 rounded-xl border border-gray-100 flex items-center justify-center p-2">
                                        <img src="{{ $product->getImage() }}" alt="{{ $product->model_name ?? $product->title }}" class="max-h-20 w-auto object-contain">
                                    </div>
                                    <div>
                                        <span class="text-xs font-semibold uppercase text-brand-accent">{{ $product->brand_name }}</span>
                                        <h3 class="text-lg font-bold text-brand-dark">{{ $product->model_name ?? $product->title }}</h3>
                                        <p class="text-xl font-extrabold text-brand-dark mt-1">TT${{ number_format($product->getPrice(), 2) }}</p>
                                    </div>
                                </div>

                                <div class="mt-4 p-3 rounded-xl bg-purple-50 border border-purple-100 text-xs">
                                    <span class="font-bold text-brand-purple block mb-0.5">Why It Matches You</span>
                                    <span class="text-gray-700 font-medium">{{ $rec['reason'] }}</span>
                                </div>

                                <div class="mt-4 grid grid-cols-2 gap-2 text-[11px] font-mono text-gray-600">
                                    <div class="px-2.5 py-1.5 rounded bg-gray-50 border border-gray-100 flex justify-between">
                                        <span>IP Rating</span>
                                        <span class="font-bold text-brand-dark">{{ $product->ip_rating }}</span>
                                    </div>
                                    <div class="px-2.5 py-1.5 rounded bg-gray-50 border border-gray-100 flex justify-between">
                                        <span>Refresh Rate</span>
                                        <span class="font-bold text-brand-dark">{{ $product->display_refresh_hz }}Hz</span>
                                    </div>
                                    <div class="px-2.5 py-1.5 rounded bg-gray-50 border border-gray-100 flex justify-between">
                                        <span>Camera</span>
                                        <span class="font-bold text-brand-dark">{{ $product->main_camera_mp }}MP {{ $product->has_ois ? 'OIS' : '' }}</span>
                                    </div>
                                    <div class="px-2.5 py-1.5 rounded bg-gray-50 border border-gray-100 flex justify-between">
                                        <span>Battery</span>
                                        <span class="font-bold text-brand-dark">{{ $product->battery_mah }}mAh</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 pt-4 border-t border-gray-100 flex items-center gap-3">
                                <a href="{{ route('store.details', $product->id) }}" class="flex-1 text-center py-2.5 px-4 rounded-lg bg-brand-blue hover:bg-brand-purple text-white text-xs font-semibold transition no-underline">
                                    View Specs &amp; ROMs
                                </a>
                                <form action="{{ route('compare.add', $product->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="py-2.5 px-4 rounded-lg bg-brand-light hover:bg-gray-200 text-brand-dark border border-gray-200 text-xs font-semibold transition">
                                        + Compare
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
