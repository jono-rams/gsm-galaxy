<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;

class LoyaltyService
{
    public const int XP_WIZARD = 50;

    public const int XP_COMPARISON = 30;

    public const int XP_REVIEW = 75;

    public const int XP_PURCHASE_PER_1000_TTD = 100;

    public const int SILVER_THRESHOLD = 250;

    public const int GOLD_THRESHOLD = 600;

    /**
     * Compute the user's current VIP tier, automatic discount, and progress toward the next tier.
     *
     * @return array{current_tier: string, xp_points: int, discount_percent: int, next_tier: ?string, next_threshold: int, xp_to_next: int, progress_percent: int, has_early_access: bool}
     */
    public function getTierProgress(User $user): array
    {
        $xp = (int) ($user->xp_points ?? 0);
        $currentTier = User::resolveVipTier($xp);

        if ($user->vip_tier !== $currentTier) {
            $user->vip_tier = $currentTier;
            $user->save();
        }

        if ($currentTier === 'Gold') {
            return [
                'current_tier' => 'Gold',
                'xp_points' => $xp,
                'discount_percent' => 10,
                'next_tier' => null,
                'next_threshold' => self::GOLD_THRESHOLD,
                'xp_to_next' => 0,
                'progress_percent' => 100,
                'has_early_access' => true,
            ];
        }

        if ($currentTier === 'Silver') {
            // Measure progress within the Silver band (250 to 600 XP) rather than from 0
            $span = self::GOLD_THRESHOLD - self::SILVER_THRESHOLD;
            $gained = max(0, $xp - self::SILVER_THRESHOLD);
            $progress = (int) min(99, round(($gained / $span) * 100));

            return [
                'current_tier' => 'Silver',
                'xp_points' => $xp,
                'discount_percent' => 5,
                'next_tier' => 'Gold',
                'next_threshold' => self::GOLD_THRESHOLD,
                'xp_to_next' => max(0, self::GOLD_THRESHOLD - $xp),
                'progress_percent' => $progress,
                'has_early_access' => true,
            ];
        }

        $progress = (int) min(99, round(($xp / self::SILVER_THRESHOLD) * 100));

        return [
            'current_tier' => 'Bronze',
            'xp_points' => $xp,
            'discount_percent' => 0,
            'next_tier' => 'Silver',
            'next_threshold' => self::SILVER_THRESHOLD,
            'xp_to_next' => max(0, self::SILVER_THRESHOLD - $xp),
            'progress_percent' => $progress,
            'has_early_access' => false,
        ];
    }

    /**
     * Evaluate all four achievement badges for the authenticated user.
     *
     * @return list<array{key: string, name: string, description: string, unlock_instruction: string, action_label: string, action_url: string, xp_reward: string, unlocked: bool, unlocked_at: ?string}>
     */
    public function getBadges(User $user): array
    {
        $logsByType = $user->xpLogs()
            ->orderBy('created_at')
            ->get()
            ->groupBy('action_type');

        $comparisonLog = $logsByType->get('comparison_completed')?->first();
        $wizardLog = $logsByType->get('wizard_completed')?->first();
        $reviewLog = $logsByType->get('review_submitted')?->first();
        $isVip = in_array(User::resolveVipTier((int) ($user->xp_points ?? 0)), ['Silver', 'Gold'], true);

        return [
            [
                'key' => 'tech_enthusiast',
                'name' => 'Tech Enthusiast',
                'description' => 'Compared two or more smartphones side by side to evaluate specs and local band support.',
                'unlock_instruction' => 'Compare at least 2 smartphones on the Compare Specs page.',
                'action_label' => 'Compare Specs',
                'action_url' => route('compare.index'),
                'xp_reward' => '+'.self::XP_COMPARISON.' XP',
                'unlocked' => $comparisonLog !== null,
                'unlocked_at' => $comparisonLog?->created_at?->format('M j, Y'),
            ],
            [
                'key' => 'rom_explorer',
                'name' => 'ROM Explorer',
                'description' => 'Completed the Guided AI Discovery Wizard and explored regional ROM compatibility.',
                'unlock_instruction' => 'Complete the 3-step Guided AI Discovery Wizard.',
                'action_label' => 'Launch Wizard',
                'action_url' => route('wizard.index'),
                'xp_reward' => '+'.self::XP_WIZARD.' XP',
                'unlocked' => $wizardLog !== null,
                'unlocked_at' => $wizardLog?->created_at?->format('M j, Y'),
            ],
            [
                'key' => 'verified_critic',
                'name' => 'Verified Critic',
                'description' => 'Contributed a technical smartphone review covering camera, battery, or ROM performance.',
                'unlock_instruction' => 'Submit a technical review using the form below.',
                'action_label' => 'Write Review',
                'action_url' => '#technical-review-form',
                'xp_reward' => '+'.self::XP_REVIEW.' XP',
                'unlocked' => $reviewLog !== null,
                'unlocked_at' => $reviewLog?->created_at?->format('M j, Y'),
            ],
            [
                'key' => 'vip_member',
                'name' => 'VIP Member',
                'description' => 'Reached Silver (250+ XP) or Gold (600+ XP) tier to unlock automatic discounts and early access.',
                'unlock_instruction' => 'Earn at least 250 XP across comparisons, reviews, wizard runs, or orders.',
                'action_label' => 'Browse Products',
                'action_url' => route('store.index'),
                'xp_reward' => '5%–10% Off',
                'unlocked' => $isVip,
                'unlocked_at' => $isVip ? 'Active Tier' : null,
            ],
        ];
    }

    /**
     * Submit a technical smartphone review and award XP once per product per user.
     *
     * @return array{awarded: bool, xp_awarded: int, message: string}
     */
    public function submitTechnicalReview(
        User $user,
        Product $product,
        int $rating,
        string $headline,
        Request $request
    ): array {
        $modelName = $product->model_name ?? $product->title;
        $sessionKey = "xp_awarded.review_product_{$product->id}";

        // Check both the database log and current session so users can only earn review XP once per phone
        $alreadyReviewedInDb = $user->xpLogs()
            ->where('action_type', 'review_submitted')
            ->where('description', 'like', "%{$modelName}%")
            ->exists();

        if ($alreadyReviewedInDb || $request->session()->get($sessionKey, false)) {
            return [
                'awarded' => false,
                'xp_awarded' => 0,
                'message' => "You have already claimed technical review XP for {$modelName}. Select another handset to review.",
            ];
        }

        $user->awardXp(
            self::XP_REVIEW,
            'review_submitted',
            "Submitted {$rating}/5 technical review for {$modelName}: {$headline}"
        );

        $request->session()->put($sessionKey, true);

        return [
            'awarded' => true,
            'xp_awarded' => self::XP_REVIEW,
            'message' => "Thank you! Your technical review for {$modelName} earned +".self::XP_REVIEW.' XP and unlocked the Verified Critic badge.',
        ];
    }
}
