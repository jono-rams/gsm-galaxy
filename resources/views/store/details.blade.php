@extends('layouts.app')

@section('content')
<div
    class="bg-brand-light py-10"
    x-data="{
        variants: {{ Js::from($variants) }},
        selectedVariant: {{ Js::from($variants->first()) }},
        quantity: 1,
        showCnModal: false,
        cnDisclaimerAccepted: false,
        selectVariant(variant) {
            this.selectedVariant = variant;
            if (variant.rom_type === 'CN' && !this.cnDisclaimerAccepted) {
                this.showCnModal = true;
            }
        },
        switchBackToGlobal() {
            const safeVariant = this.variants.find(v => v.rom_type !== 'CN') || this.variants[0];
            this.selectedVariant = safeVariant;
            this.showCnModal = false;
        },
        handleAddToCart(event) {
            if (this.selectedVariant.rom_type === 'CN' && !this.cnDisclaimerAccepted) {
                event.preventDefault();
                this.showCnModal = true;
            }
        }
    }"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <nav class="text-xs text-gray-500 mb-6 flex items-center gap-2">
            <a href="{{ route('home') }}" class="hover:text-brand-purple no-underline">Home</a>
            <span>/</span>
            <a href="{{ route('store.index') }}" class="hover:text-brand-purple no-underline">Products</a>
            <span>/</span>
            <span class="text-brand-dark font-semibold">{{ $product->model_name ?? $product->title }}</span>
        </nav>

        <!-- Primary Handset Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
                <!-- Left Image & Match Callout -->
                <div class="lg:col-span-5 flex flex-col justify-between bg-brand-light/50 rounded-xl p-6 border border-gray-100">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <span class="px-3 py-1 rounded-md text-xs font-semibold bg-white border border-gray-200 text-brand-dark uppercase">
                            {{ $product->brand_name }}
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-brand-purple text-white shadow-sm">
                            {{ $matchEvaluation['score'] ?? $product->getMatchScore() }}% Smart Match Score
                        </span>
                    </div>

                    <div class="h-80 flex items-center justify-center p-4">
                        <img src="{{ $product->getImage() }}" alt="{{ $product->model_name ?? $product->title }}" class="max-h-72 w-auto object-contain drop-shadow-xl">
                    </div>

                    <div class="mt-4 p-3 rounded-lg bg-white border border-gray-200 text-xs text-gray-600">
                        <div class="flex items-center justify-between gap-2 mb-0.5">
                            <span class="font-bold text-brand-purple">Why It Matches You</span>
                            <span class="text-[11px] font-semibold text-gray-400">{{ $scoringContext['mode_label'] ?? 'Recommended for Trinidad & Tobago' }}</span>
                        </div>
                        <span class="font-mono">{{ $matchEvaluation['reason'] ?? $product->getMatchSummary() }}</span>
                    </div>
                </div>

                <!-- Right Details & Dynamic ROM Toggle (AF04) -->
                <div class="lg:col-span-7 flex flex-col justify-between">
                    <div>
                        <h1 class="text-3xl font-extrabold text-brand-dark">{{ $product->model_name ?? $product->title }}</h1>
                        <p class="mt-2 text-gray-600 text-sm leading-relaxed">{{ $product->full_description }}</p>

                        <!-- Price & Stock -->
                        <div class="mt-6 flex flex-wrap items-baseline gap-4 pb-6 border-b border-gray-100">
                            <span class="text-3xl font-extrabold text-brand-dark">
                                TT$<span x-text="Number(selectedVariant.price_ttd).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                            </span>
                            <span
                                class="px-2.5 py-1 rounded-full text-xs font-semibold"
                                :class="selectedVariant.stock_quantity > 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                x-text="selectedVariant.stock_quantity > 0 ? selectedVariant.stock_quantity + ' in stock (' + selectedVariant.rom_type + ' ROM)' : 'Out of Stock'"
                            ></span>
                        </div>

                        <!-- Dynamic ROM Selection Toggle (AF04) -->
                        <div class="mt-6">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-700">Select Regional Firmware Variant (ROM)</span>
                                <span class="text-xs text-gray-500">Digicel &amp; Bmobile Network Verification</span>
                            </div>

                            <div class="flex flex-wrap gap-3">
                                <template x-for="variant in variants" :key="variant.rom_type + '-' + variant.id">
                                    <button
                                        type="button"
                                        @click="selectVariant(variant)"
                                        class="px-4 py-2.5 rounded-lg text-sm font-semibold border transition flex items-center gap-2"
                                        :class="selectedVariant.rom_type === variant.rom_type
                                            ? (variant.rom_type === 'CN' ? 'bg-amber-600 text-white border-amber-600 shadow-sm' : 'bg-brand-purple text-white border-brand-purple shadow-sm')
                                            : 'bg-white text-gray-700 border-gray-300 hover:border-brand-purple'"
                                    >
                                        <span x-text="variant.rom_type + ' ROM'"></span>
                                        <span class="text-xs opacity-90" x-text="'TT$' + Number(variant.price_ttd).toLocaleString()"></span>
                                    </button>
                                </template>
                            </div>

                            <!-- Regional Compatibility Badges -->
                            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div
                                    class="p-3 rounded-lg border text-xs flex items-center gap-2.5"
                                    :class="selectedVariant.supports_band_4 ? 'bg-green-50 border-green-200 text-green-800' : 'bg-amber-50 border-amber-300 text-amber-900'"
                                >
                                    <span class="font-bold uppercase" x-text="selectedVariant.supports_band_4 ? 'AWS Band 4 Verified' : 'No AWS Band 4 — Rural LTE Risk'"></span>
                                </div>

                                <div
                                    class="p-3 rounded-lg border text-xs flex items-center gap-2.5"
                                    :class="selectedVariant.gms_preinstalled ? 'bg-green-50 border-green-200 text-green-800' : 'bg-amber-50 border-amber-300 text-amber-900'"
                                >
                                    <span class="font-bold uppercase" x-text="selectedVariant.gms_preinstalled ? 'Google Mobile Services (GMS) Included' : 'No Native GMS — Manual Setup Required'"></span>
                                </div>
                            </div>

                            <!-- Variant Disclaimer Info Box -->
                            <div
                                class="mt-3 p-3.5 rounded-lg border text-xs leading-relaxed"
                                :class="selectedVariant.rom_type === 'CN' ? 'bg-amber-50 border-amber-300 text-amber-900' : 'bg-blue-50 border-blue-200 text-brand-blue'"
                            >
                                <p x-text="selectedVariant.disclaimer_text"></p>
                                <template x-if="selectedVariant.rom_type === 'CN'">
                                    <div class="mt-2 flex items-center justify-between">
                                        <span class="font-semibold" x-text="cnDisclaimerAccepted ? 'Chinese ROM disclaimer acknowledged.' : 'Mandatory acknowledgment required before adding to cart.'"></span>
                                        <button type="button" @click="showCnModal = true" class="underline font-bold ml-2">
                                            Review Disclaimer
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Add to Cart Form -->
                    <form action="{{ route('cart.store') }}" method="POST" @submit="handleAddToCart($event)" class="mt-8 pt-6 border-t border-gray-100">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="firmware_variant_id" :value="selectedVariant.id">
                        <input type="hidden" name="rom_type" :value="selectedVariant.rom_type">
                        <input type="hidden" name="cn_disclaimer_acknowledged" :value="cnDisclaimerAccepted ? 1 : 0">

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4">
                            <div class="flex items-center border border-gray-300 rounded-lg bg-white">
                                <label for="quantity" class="sr-only">Quantity</label>
                                <input type="number" name="quantity" id="quantity" x-model.number="quantity" min="1" :max="Math.max(1, selectedVariant.stock_quantity)" class="w-20 text-center border-none rounded-lg text-sm font-semibold focus:ring-0">
                            </div>

                            <button
                                type="submit"
                                :disabled="selectedVariant.stock_quantity <= 0"
                                class="flex-1 py-3 px-6 rounded-lg text-white font-semibold text-sm shadow-md transition disabled:opacity-50"
                                :class="selectedVariant.rom_type === 'CN' && !cnDisclaimerAccepted ? 'bg-amber-600 hover:bg-amber-700' : 'bg-brand-blue hover:bg-brand-purple'"
                            >
                                <span x-text="selectedVariant.rom_type === 'CN' && !cnDisclaimerAccepted ? 'Acknowledge CN ROM Warning to Add to Cart' : 'Add Selected ROM to Cart'"></span>
                            </button>
                        </div>
                    </form>

                    <!-- Add to Comparison Action (CF04) -->
                    <div class="mt-3">
                        @if (in_array($product->id, (array) session('compare_ids', []), true))
                            <a href="{{ route('compare.index') }}" class="inline-flex items-center justify-center w-full py-2.5 px-4 rounded-lg bg-purple-50 hover:bg-purple-100 text-brand-purple border border-purple-200 text-xs font-semibold transition no-underline">
                                Added to Comparison &bull; Open Side-by-Side Comparison &rarr;
                            </a>
                        @else
                            <form action="{{ route('compare.add', $product->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-brand-light hover:bg-gray-200 text-brand-dark border border-gray-200 text-xs font-semibold transition">
                                    + Add to Side-by-Side Comparison
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Full Technical Specifications (CF02) -->
        <div class="mt-8 bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8">
            <h2 class="text-xl font-extrabold text-brand-dark mb-4">Full Hardware &amp; Compatibility Specification</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="flex justify-between p-3 rounded-lg bg-gray-50 border border-gray-100">
                    <span class="text-gray-500 font-medium">Brand / Model</span>
                    <span class="font-semibold text-brand-dark">{{ $product->brand_name }} &mdash; {{ $product->model_name ?? $product->title }}</span>
                </div>
                <div class="flex justify-between p-3 rounded-lg bg-gray-50 border border-gray-100">
                    <span class="text-gray-500 font-medium">Processor / Chipset</span>
                    <span class="font-mono font-semibold text-brand-dark">{{ $product->chipset }}</span>
                </div>
                <div class="flex justify-between p-3 rounded-lg bg-gray-50 border border-gray-100">
                    <span class="text-gray-500 font-medium">Memory &amp; Storage</span>
                    <span class="font-mono font-semibold text-brand-dark">{{ $product->ram_gb }}GB RAM / {{ $product->storage_gb }}GB</span>
                </div>
                <div class="flex justify-between p-3 rounded-lg bg-gray-50 border border-gray-100">
                    <span class="text-gray-500 font-medium">Display Refresh Rate</span>
                    <span class="font-mono font-semibold text-brand-dark">{{ $product->display_refresh_hz }}Hz</span>
                </div>
                <div class="flex justify-between p-3 rounded-lg bg-gray-50 border border-gray-100">
                    <span class="text-gray-500 font-medium">Main Camera &amp; Stabilization</span>
                    <span class="font-mono font-semibold text-brand-dark">{{ $product->main_camera_mp }}MP ({{ $product->has_ois ? 'OIS Enabled' : 'Standard EIS' }})</span>
                </div>
                <div class="flex justify-between p-3 rounded-lg bg-gray-50 border border-gray-100">
                    <span class="text-gray-500 font-medium">Ingress Protection (Durability)</span>
                    <span class="font-mono font-semibold text-brand-dark">{{ $product->ip_rating }}</span>
                </div>
                <div class="flex justify-between p-3 rounded-lg bg-gray-50 border border-gray-100">
                    <span class="text-gray-500 font-medium">Battery Capacity</span>
                    <span class="font-mono font-semibold text-brand-dark">{{ $product->battery_mah }}mAh</span>
                </div>
                <div class="flex justify-between p-3 rounded-lg bg-gray-50 border border-gray-100">
                    <span class="text-gray-500 font-medium">Smart Match Score</span>
                    <span class="font-mono font-bold text-brand-purple">{{ $product->getMatchScore() }}% Match</span>
                </div>
            </div>
        </div>

        <!-- Related Handsets -->
        @if ($relatedProducts->isNotEmpty())
            <div class="mt-10">
                <h2 class="text-xl font-extrabold text-brand-dark mb-4">Compare Similar Smartphones</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    @foreach ($relatedProducts as $related)
                        <div class="bg-white rounded-xl border border-gray-200 p-5 flex flex-col justify-between shadow-sm">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs font-semibold text-brand-accent uppercase">{{ $related->brand_name }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-brand-purple text-white">{{ $related->getMatchScore() }}% Match</span>
                                </div>
                                <h3 class="text-base font-bold text-brand-dark">{{ $related->model_name ?? $related->title }}</h3>
                                <p class="text-xs font-mono text-gray-500 mt-1">{{ $related->ip_rating }} &bull; {{ $related->display_refresh_hz }}Hz &bull; {{ $related->main_camera_mp }}MP</p>
                            </div>
                            <div class="mt-4 flex items-center justify-between">
                                <span class="text-base font-extrabold text-brand-dark">TT${{ number_format($related->getPrice(), 2) }}</span>
                                <a href="{{ route('store.details', $related->id) }}" class="text-xs font-semibold text-brand-blue hover:text-brand-purple no-underline">View Specs &rarr;</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Chinese ROM Compatibility Disclaimer Modal (AF04) -->
    <div
        x-show="showCnModal"
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/75 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cn-rom-modal-title"
    >
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border-2 border-amber-400">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <span class="inline-block px-2.5 py-0.5 rounded bg-amber-100 text-amber-800 text-xs font-bold uppercase">Regional Firmware Warning</span>
                    <h3 id="cn-rom-modal-title" class="text-xl font-extrabold text-brand-dark mt-2">
                        Chinese (CN) ROM Compatibility Disclaimer
                    </h3>
                </div>
                <button type="button" @click="showCnModal = false" class="text-gray-400 hover:text-gray-600 text-xl font-bold">&times;</button>
            </div>

            <div class="mt-4 p-4 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-900 space-y-2">
                <p x-text="selectedVariant.disclaimer_text"></p>
                <ul class="list-disc pl-5 text-xs space-y-1">
                    <li>May lack <strong>AWS Band 4 (1700/2100MHz)</strong> required for reliable Digicel &amp; Bmobile rural LTE.</li>
                    <li>Google Mobile Services (GMS / Play Store) may require manual installation.</li>
                    <li>No local return coverage for regional firmware incompatibility.</li>
                </ul>
            </div>

            <label class="mt-4 flex items-start gap-2.5 text-sm text-gray-800 cursor-pointer">
                <input type="checkbox" x-model="cnDisclaimerAccepted" class="mt-1 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                <span>I understand and accept the Chinese (CN) ROM firmware and Digicel/Bmobile network band limitations.</span>
            </label>

            <div class="mt-6 flex flex-col sm:flex-row justify-end gap-3">
                <button type="button" @click="switchBackToGlobal()" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 text-sm font-semibold hover:bg-gray-50">
                    Switch Back to Global ROM
                </button>
                <button
                    type="button"
                    @click="if (cnDisclaimerAccepted) { showCnModal = false; }"
                    :disabled="!cnDisclaimerAccepted"
                    class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold disabled:opacity-50"
                >
                    Confirm Chinese ROM Selection
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
