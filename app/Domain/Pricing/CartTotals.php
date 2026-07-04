<?php

namespace App\Domain\Pricing;

use App\Support\Money;

final class CartTotals
{
    /**
     * @param  LineTotal[]  $lines
     */
    public function __construct(
        public readonly Money $subtotal,
        public readonly Money $discountTotal,
        public readonly Money $shippingTotal,
        public readonly Money $cgstTotal,
        public readonly Money $sgstTotal,
        public readonly Money $igstTotal,
        public readonly Money $grandTotal,
        public readonly array $lines,
    ) {}

    public function taxTotal(): Money
    {
        return $this->cgstTotal->add($this->sgstTotal)->add($this->igstTotal);
    }
}
