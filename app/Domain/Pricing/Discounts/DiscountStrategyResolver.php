<?php

namespace App\Domain\Pricing\Discounts;

use App\Domain\Pricing\Contracts\DiscountStrategy;
use App\Enums\CouponType;
use App\Models\Coupon;

class DiscountStrategyResolver
{
    public function resolve(Coupon $coupon): DiscountStrategy
    {
        if (! empty($coupon->bogo_config)) {
            return new BogoDiscountStrategy;
        }

        return match ($coupon->type) {
            CouponType::Percentage => new PercentageDiscountStrategy,
            CouponType::Fixed => new FixedDiscountStrategy,
            CouponType::FreeShipping => new FreeShippingDiscountStrategy,
        };
    }
}
