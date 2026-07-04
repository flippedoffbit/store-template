<?php

namespace App\Domain\Pricing\Shipping;

use App\Support\Money;

final class ShippingContext
{
    public function __construct(
        public readonly Money $cartSubtotal,
        public readonly int $totalWeightGrams,
        public readonly ?int $shippingClassId,
    ) {}
}
