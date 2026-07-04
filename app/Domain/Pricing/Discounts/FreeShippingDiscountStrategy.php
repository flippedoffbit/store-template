<?php

namespace App\Domain\Pricing\Discounts;

use App\Domain\Pricing\Contracts\DiscountStrategy;
use App\Models\Coupon;
use App\Support\Money;

class FreeShippingDiscountStrategy implements DiscountStrategy
{
    public function apply(Coupon $coupon, array $lines): DiscountResult
    {
        return new DiscountResult(Money::zero(), freeShipping: true);
    }
}
