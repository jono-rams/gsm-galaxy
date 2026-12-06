<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatbotQueryRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class ChatbotController extends Controller
{
    /**
     * Handle a virtual sales assistant query using live smartphone inventory and Trinidad & Tobago compatibility rules.
     */
    public function query(ChatbotQueryRequest $request): JsonResponse
    {
        $rawMessage = trim((string) $request->validated('message'));
        $message = strtolower($rawMessage);
        $budget = $this->extractBudgetTtd($rawMessage);

        if ($this->matchesAny($message, ['warranty', 'broken', 'repair', 'refund', 'return', 'human', 'agent', 'support'])) {
            return $this->escalationResponse(
                'For warranty coverage, repairs, returns, or account-specific questions, our technical support team in Trinidad & Tobago can assist you directly.'
            );
        }

        if ($this->matchesAny($message, ['band 4', 'band4', 'digicel', 'bmobile', 'lte', '5g', 'network', 'signal', 'carrier'])) {
            $verified = Product::with('firmwareVariants')
                ->where('status', 'active')
                ->whereHas('firmwareVariants', fn ($q) => $q->where('supports_band_4', true))
                ->orderBy('price_ttd')
                ->take(3)
                ->get();

            return response()->json([
                'reply' => 'Global and EEA ROM smartphones at GSM Galaxy include AWS Band 4 (1700/2100MHz) for reliable Digicel and Bmobile 4G LTE across Trinidad & Tobago. Chinese (CN) ROM imports often omit Band 4 in rural areas. Here are verified Band 4 options currently in stock:',
                'products' => $this->formatProducts($verified),
                'actions' => [
                    ['label' => 'Browse Band 4 Verified Phones', 'url' => route('store.index', ['band_4' => 1])],
                    ['label' => 'Ask Support About a Specific Model', 'url' => route('contact.index', ['topic' => 'AWS Band 4 / Global ROM Verification'])],
                ],
                'escalate' => false,
            ]);
        }

        if ($this->matchesAny($message, ['rom', 'chinese', 'cn ', 'global', 'eea', 'gms', 'play store', 'google play'])) {
            return response()->json([
                'reply' => 'Here is the quick breakdown of our Regional ROM options: Global and EEA ROMs ship with Google Mobile Services (Play Store) pre-installed and AWS Band 4 LTE support for Digicel/Bmobile. Chinese (CN) ROMs cost less, but may lack AWS Band 4 and require manual Google Play setup—which is why we show a compatibility disclaimer before checkout.',
                'products' => [],
                'actions' => [
                    ['label' => 'Browse Global ROM Phones', 'url' => route('store.index', ['rom_type' => 'Global'])],
                    ['label' => 'Launch Discovery Wizard', 'url' => route('wizard.index')],
                ],
                'escalate' => false,
            ]);
        }

        if ($this->matchesAny($message, ['vip', 'xp', 'discount', 'loyalty', 'bronze', 'silver', 'gold', 'badge', 'points'])) {
            return response()->json([
                'reply' => 'Our VIP Loyalty Club rewards you automatically: Bronze (0–249 XP, 0% off), Silver (250–599 XP, 5% automatic cart discount + Free Express Shipping + Early Access), and Gold (600+ XP, 10% automatic cart discount + Priority Access). Earn XP via the Discovery Wizard (+50 XP), comparing phones (+30 XP), technical reviews (+75 XP), and purchases (+100 XP per TT$1,000 spent).',
                'products' => [],
                'actions' => [
                    ['label' => 'Open VIP Loyalty Club', 'url' => route('loyalty.dashboard')],
                    ['label' => 'Earn +50 XP in Discovery Wizard', 'url' => route('wizard.index')],
                ],
                'escalate' => false,
            ]);
        }

        if ($this->matchesAny($message, ['shipping', 'delivery', 'express', 'courier', 'stripe', 'pay', 'tobago'])) {
            return response()->json([
                'reply' => 'We deliver across Trinidad & Tobago with three courier tiers: Standard Shipping (TT$10, 3 business days), Express Shipping (TT$13, 1 business day), and Free Express Shipping (unlocked automatically for Silver/Gold VIPs or orders over TT$5,000). You can pay securely via Stripe Checkout.',
                'products' => [],
                'actions' => [
                    ['label' => 'Browse Products', 'url' => route('store.index')],
                ],
                'escalate' => false,
            ]);
        }

        if ($this->matchesAny($message, ['camera', 'ois', 'photo', 'video', 'creator', 'leica', 'zeiss'])) {
            $query = Product::with('firmwareVariants')
                ->where('status', 'active')
                ->where('has_ois', true);

            if ($budget !== null) {
                $query->where('price_ttd', '<=', $budget);
            }

            $matches = $query
                ->orderByDesc('main_camera_mp')
                ->orderBy('price_ttd')
                ->take(3)
                ->get();

            $budgetText = $budget !== null ? ' under TT$'.number_format($budget, 0) : '';

            if ($matches->isEmpty()) {
                return response()->json([
                    'reply' => "I couldn't find an OIS camera phone{$budgetText} right now, but our Discovery Wizard can show you the closest high-scoring camera options.",
                    'products' => [],
                    'actions' => [
                        ['label' => 'Launch Discovery Wizard', 'url' => route('wizard.index')],
                        ['label' => 'All OIS Camera Phones', 'url' => route('store.index', ['has_ois' => 1])],
                    ],
                    'escalate' => false,
                ]);
            }

            return response()->json([
                'reply' => "Here are our top OIS camera smartphones{$budgetText} in stock right now:",
                'products' => $this->formatProducts($matches),
                'actions' => [
                    ['label' => 'Filter All OIS Phones', 'url' => route('store.index', ['has_ois' => 1])],
                    ['label' => 'Launch Discovery Wizard', 'url' => route('wizard.index')],
                ],
                'escalate' => false,
            ]);
        }

        if ($this->matchesAny($message, ['gaming', 'game', '144hz', '165hz', 'refresh', 'fps', 'snapdragon', 'rog'])) {
            $query = Product::with('firmwareVariants')
                ->where('status', 'active')
                ->where('display_refresh_hz', '>=', 120);

            if ($budget !== null) {
                $query->where('price_ttd', '<=', $budget);
            }

            $matches = $query
                ->orderByDesc('display_refresh_hz')
                ->orderByDesc('ram_gb')
                ->take(3)
                ->get();

            return response()->json([
                'reply' => 'For high-refresh mobile gaming, here are our fastest displays and flagship processors currently in stock:',
                'products' => $this->formatProducts($matches),
                'actions' => [
                    ['label' => 'Filter 144Hz+ Phones', 'url' => route('store.index', ['refresh_hz' => 144])],
                    ['label' => 'Compare Specs Side by Side', 'url' => route('compare.index')],
                ],
                'escalate' => false,
            ]);
        }

        if ($this->matchesAny($message, ['ip68', 'waterproof', 'water', 'dust', 'battery', 'durab'])) {
            $query = Product::with('firmwareVariants')
                ->where('status', 'active')
                ->where('ip_rating', 'IP68');

            if ($budget !== null) {
                $query->where('price_ttd', '<=', $budget);
            }

            $matches = $query->orderByDesc('battery_mah')->take(3)->get();

            return response()->json([
                'reply' => 'Here are our IP68 water and dust resistant smartphones with strong battery endurance:',
                'products' => $this->formatProducts($matches),
                'actions' => [
                    ['label' => 'View All IP68 Phones', 'url' => route('store.index', ['ip_rating' => 'IP68'])],
                ],
                'escalate' => false,
            ]);
        }

        $brandMatches = $this->findByBrandOrBudget($message, $budget);
        if ($brandMatches->isNotEmpty()) {
            return response()->json([
                'reply' => 'Here are the matching smartphones currently available in our Trinidad & Tobago inventory:',
                'products' => $this->formatProducts($brandMatches),
                'actions' => [
                    ['label' => 'Browse Full Store', 'url' => route('store.index')],
                    ['label' => 'Compare Specs', 'url' => route('compare.index')],
                ],
                'escalate' => false,
            ]);
        }

        return $this->escalationResponse(
            "I'm not completely sure about that request, but our GSM Galaxy technical team would be happy to help you directly."
        );
    }

    /**
     * Build a polite fallback response linking to the Contact Us support form.
     */
    protected function escalationResponse(string $reply): JsonResponse
    {
        return response()->json([
            'reply' => $reply,
            'products' => [],
            'actions' => [
                ['label' => 'Contact Technical Support', 'url' => route('contact.index', ['topic' => 'Warranty & Technical Support'])],
                ['label' => 'Launch Discovery Wizard', 'url' => route('wizard.index')],
            ],
            'escalate' => true,
        ]);
    }

    /**
     * Check whether the normalized message contains any keyword from the list.
     *
     * @param  list<string>  $keywords
     */
    protected function matchesAny(string $message, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (str_contains($message, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract a TTD budget limit from the user's message, if mentioned.
     */
    protected function extractBudgetTtd(string $message): ?float
    {
        // Pull out numbers like "under 4500" or "TT$4,500" from free-text chat questions
        if (preg_match('/(?:under|below|max|budget|tt\$|\$)\s*(\d[\d,]{2,5})/i', $message, $matches) === 1) {
            $numeric = (float) str_replace(',', '', $matches[1]);
            if ($numeric >= 1000 && $numeric <= 20000) {
                return $numeric;
            }
        }

        return null;
    }

    /**
     * Search active inventory by recognized brand name or TTD budget ceiling.
     *
     * @return Collection<int, Product>
     */
    protected function findByBrandOrBudget(string $message, ?float $budget): Collection
    {
        $brands = ['xiaomi', 'vivo', 'nothing', 'sony', 'asus', 'realme', 'oneplus'];
        $matchedBrand = null;

        foreach ($brands as $brand) {
            if (str_contains($message, $brand)) {
                $matchedBrand = $brand;
                break;
            }
        }

        if ($matchedBrand === null && $budget === null) {
            return collect();
        }

        $query = Product::with('firmwareVariants')->where('status', 'active');

        if ($matchedBrand !== null) {
            $query->whereRaw('LOWER(brand_name) = ?', [$matchedBrand]);
        }

        if ($budget !== null) {
            $query->where('price_ttd', '<=', $budget);
        }

        return $query->orderBy('price_ttd')->take(3)->get();
    }

    /**
     * Format product records for compact chat recommendation cards.
     *
     * @param  Collection<int, Product>  $products
     * @return list<array{name: string, brand: string, price_ttd: string, specs: string, url: string}>
     */
    protected function formatProducts(Collection $products): array
    {
        return $products->map(function (Product $product): array {
            return [
                'name' => (string) ($product->model_name ?? $product->title),
                'brand' => (string) $product->brand_name,
                'price_ttd' => 'TT$'.number_format($product->getPrice(), 2),
                'specs' => "{$product->ram_gb}GB/{$product->storage_gb}GB · {$product->display_refresh_hz}Hz · {$product->main_camera_mp}MP ".($product->has_ois ? 'OIS' : 'EIS')." · {$product->ip_rating}",
                'url' => route('store.details', $product->id),
            ];
        })->values()->all();
    }
}
