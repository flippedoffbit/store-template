<?php

namespace App\Domain\Pricing;

use App\Domain\Pricing\Tax\TaxBreakdown;
use App\Support\Money;

final class LineTotal
{
    public function __construct(
        public readonly CartLine $line,
        public readonly Money $lineSubtotal,
        public readonly Money $discountAllocated,
        public readonly TaxBreakdown $tax,
    ) {}

    public function total(): Money
    {
        return $this->lineSubtotal->subtract($this->discountAllocated)->add($this->tax->taxTotal());
    }
}
