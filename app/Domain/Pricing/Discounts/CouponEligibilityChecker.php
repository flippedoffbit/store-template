<?php

namespace App\Domain\Pricing\Discounts;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Carbon;

class CouponEligibilityChecker
{
    /**
     * @param  EligibleLine[]  $lines
     * @param  Coupon[]  $alreadyAppliedCoupons  other coupons already applied to this same cart
     */
    public function check(
        Coupon $coupon,
        array $lines,
        Money $cartSubtotal,
        ?User $user,
        array $alreadyAppliedCoupons = []
    ): EligibilityResult {
        if (! $coupon->is_active) {
            return EligibilityResult::rejected('coupon_inactive');
        }

        $now = Carbon::now();

        if ($coupon->starts_at !== null && $now->lt($coupon->starts_at)) {
            return EligibilityResult::rejected('not_started');
        }

        if ($coupon->expires_at !== null && $now->gt($coupon->expires_at)) {
            return EligibilityResult::rejected('expired');
        }

        if ($coupon->min_cart_subtotal_paise !== null && $cartSubtotal->lessThan($coupon->min_cart_subtotal_paise)) {
            return EligibilityResult::rejected('below_min_cart_subtotal');
        }

        $totalQuantity = array_sum(array_map(fn (EligibleLine $line) => $line->quantity, $lines));

        if ($coupon->min_quantity !== null && $totalQuantity < $coupon->min_quantity) {
            return EligibilityResult::rejected('below_min_quantity');
        }

        if ($coupon->max_quantity !== null && $totalQuantity > $coupon->max_quantity) {
            return EligibilityResult::rejected('above_max_quantity');
        }

        if ($coupon->usage_limit_global !== null && $coupon->used_count >= $coupon->usage_limit_global) {
            return EligibilityResult::rejected('global_usage_limit_reached');
        }

        if ($user !== null && $coupon->usage_limit_per_user !== null) {
            $userRedemptions = CouponRedemption::query()
                ->where('coupon_id', $coupon->id)
                ->where('user_id', $user->id)
                ->count();

            if ($userRedemptions >= $coupon->usage_limit_per_user) {
                return EligibilityResult::rejected('per_user_usage_limit_reached');
            }
        }

        if ($coupon->first_order_only && $user !== null && Order::query()->where('user_id', $user->id)->exists()) {
            return EligibilityResult::rejected('not_first_order');
        }

        $emailRestrictions = $coupon->email_restrictions;
        if (! empty($emailRestrictions)) {
            if ($user?->email === null || ! in_array($user->email, $emailRestrictions, true)) {
                return EligibilityResult::rejected('email_not_allowed');
            }
        }

        foreach ($alreadyAppliedCoupons as $applied) {
            if ($coupon->is_individual_use || $applied->is_individual_use) {
                return EligibilityResult::rejected('individual_use_conflict');
            }

            if (! $coupon->is_stackable || ! $applied->is_stackable) {
                return EligibilityResult::rejected('not_stackable');
            }
        }

        return EligibilityResult::ok();
    }
}
