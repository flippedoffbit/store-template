<?php

namespace App\Domain\Pricing\Contracts;

use App\Domain\Pricing\Discounts\DiscountResult;
use App\Domain\Pricing\Discounts\EligibleLine;
use App\Models\Coupon;

interface DiscountStrategy
{
    /**
     * @param  EligibleLine[]  $lines  all cart lines — scoping (applies_to, exclude_sale_items) happens inside
     */
    public function apply(Coupon $coupon, array $lines): DiscountResult;
}
