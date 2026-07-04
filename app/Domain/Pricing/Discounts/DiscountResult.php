<?php

namespace App\Domain\Pricing\Discounts;

use App\Support\Money;

final class DiscountResult
{
    public function __construct(
        public readonly Money $discountAmount,
        public readonly bool $freeShipping = false,
    ) {}
}
