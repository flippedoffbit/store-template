<?php

namespace App\Domain\Pricing\Tax;

use App\Support\Money;

/**
 * Result of taxing a single amount: the net (taxable) base plus its GST
 * split. Exactly one of (cgst+sgst) or igst is non-zero for a taxed amount;
 * both are zero when the rate is 0bps or no customer zone was resolvable.
 */
final class TaxBreakdown
{
    public function __construct(
        public readonly int $rateBps,
        public readonly Money $taxableAmount,
        public readonly Money $cgst,
        public readonly Money $sgst,
        public readonly Money $igst,
    ) {}

    public function taxTotal(): Money
    {
        return $this->cgst->add($this->sgst)->add($this->igst);
    }

    public function grossAmount(): Money
    {
        return $this->taxableAmount->add($this->taxTotal());
    }
}
