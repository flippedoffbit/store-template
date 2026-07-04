<?php

namespace App\Domain\Pricing\Discounts;

use App\Domain\Pricing\Contracts\DiscountStrategy;
use App\Models\Coupon;
use App\Support\Money;

class FixedDiscountStrategy implements DiscountStrategy
{
    public function apply(Coupon $coupon, array $lines): DiscountResult
    {
        $eligible = CouponScope::eligibleLines($coupon, $lines);
        $eligibleSubtotal = EligibleLine::subtotalOf($eligible);

        $discount = Money::ofPaise($coupon->value);

        if ($discount->greaterThan($eligibleSubtotal)) {
            $discount = $eligibleSubtotal;
        }

        return new DiscountResult($discount);
    }
}
