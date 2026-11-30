<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTechnicalReviewRequest;
use App\Models\Product;
use App\Services\LoyaltyService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    public function __construct(public LoyaltyService $loyaltyService) {}

    /**
     * Display the authenticated customer's VIP Loyalty Dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $tierProgress = $this->loyaltyService->getTierProgress($user);
        $badges = $this->loyaltyService->getBadges($user);
        $unlockedCount = collect($badges)->where('unlocked', true)->count();

        $xpLogs = $user->xpLogs()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(20)
            ->get();

        $earlyAccessProducts = Product::with('firmwareVariants')
            ->where('status', 'active')
            ->whereIn('classification', ['upcoming', 'exclusive'])
            ->orderByDesc('price_ttd')
            ->get();

        $reviewableProducts = Product::where('status', 'active')
            ->orderBy('brand_name')
            ->orderBy('model_name')
            ->get();

        return view('loyalty.dashboard', [
            'user' => $user,
            'tierProgress' => $tierProgress,
            'badges' => $badges,
            'unlockedCount' => $unlockedCount,
            'xpLogs' => $xpLogs,
            'earlyAccessProducts' => $earlyAccessProducts,
            'reviewableProducts' => $reviewableProducts,
        ]);
    }

    /**
     * Process a technical smartphone review to award XP and unlock Verified Critic.
     */
    public function storeReview(StoreTechnicalReviewRequest $request): RedirectResponse
    {
        $user = $request->user();
        $product = Product::where('status', 'active')
            ->findOrFail((int) $request->validated('product_id'));

        $result = $this->loyaltyService->submitTechnicalReview(
            $user,
            $product,
            (int) $request->validated('rating'),
            (string) $request->validated('headline'),
            $request
        );

        if (! $result['awarded']) {
            return redirect()->route('loyalty.dashboard')->with('alert_warning', $result['message']);
        }

        return redirect()->route('loyalty.dashboard')->with('alert_success', $result['message']);
    }
}
