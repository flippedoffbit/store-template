<?php

namespace App\Domain\Pricing\Discounts;

use App\Support\Money;

/**
 * A cart line as seen by the discount engine — deliberately decoupled from
 * the CartItem/CartLine Eloquent shape so coupon math can be unit tested
 * against plain arrays of these.
 */
final class EligibleLine
{
    /**
     * @param  array<int, int>  $categoryIds
     */
    public function __construct(
        public readonly int $productId,
        public readonly int $variantId,
        public readonly array $categoryIds,
        public readonly int $quantity,
        public readonly Money $unitPrice,
        public readonly bool $isOnSale,
    ) {}

    public function lineSubtotal(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }

    /**
     * @param  EligibleLine[]  $lines
     */
    public static function subtotalOf(array $lines): Money
    {
        return array_reduce(
            $lines,
            fn (Money $carry, self $line): Money => $carry->add($line->lineSubtotal()),
            Money::zero()
        );
    }
}
