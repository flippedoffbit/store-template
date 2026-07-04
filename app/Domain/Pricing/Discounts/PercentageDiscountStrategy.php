<?php

namespace App\Domain\Pricing\Discounts;

use App\Domain\Pricing\Contracts\DiscountStrategy;
use App\Models\Coupon;

class PercentageDiscountStrategy implements DiscountStrategy
{
    public function apply(Coupon $coupon, array $lines): DiscountResult
    {
        $eligible = CouponScope::eligibleLines($coupon, $lines);
        $eligibleSubtotal = EligibleLine::subtotalOf($eligible);

        $discount = $eligibleSubtotal->multiplyByBps($coupon->value);

        if ($coupon->max_discount_paise !== null && $discount->greaterThan($coupon->max_discount_paise)) {
            $discount = $coupon->max_discount_paise;
        }

        return new DiscountResult($discount);
    }
}
