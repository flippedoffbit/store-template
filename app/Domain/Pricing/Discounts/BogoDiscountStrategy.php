<?php

namespace App\Domain\Pricing\Discounts;

use App\Domain\Pricing\Contracts\DiscountStrategy;
use App\Models\Coupon;
use App\Support\Money;

/**
 * Buy-X-get-Y coupons are layered on top of any CouponType via `bogo_config`
 * (there's no dedicated BOGO CouponType in the schema), shaped as:
 * {"buy_quantity": int, "get_quantity": int, "discount_bps": int}
 * (10000 = the "get" units are entirely free).
 */
class BogoDiscountStrategy implements DiscountStrategy
{
    public function apply(Coupon $coupon, array $lines): DiscountResult
    {
        $config = $coupon->bogo_config ?? [];
        $buyQuantity = max(1, (int) ($config['buy_quantity'] ?? 1));
        $getQuantity = (int) ($config['get_quantity'] ?? 0);
        $discountBps = (int) ($config['discount_bps'] ?? 10000);

        if ($getQuantity <= 0) {
            return new DiscountResult(Money::zero());
        }

        $eligible = CouponScope::eligibleLines($coupon, $lines);

        $unitPrices = [];
        foreach ($eligible as $line) {
            for ($i = 0; $i < $line->quantity; $i++) {
                $unitPrices[] = $line->unitPrice->paise();
            }
        }

        sort($unitPrices);

        $bundleSize = $buyQuantity + $getQuantity;
        $freeUnits = intdiv(count($unitPrices), $bundleSize) * $getQuantity;

        $discountPaise = 0;
        foreach (array_slice($unitPrices, 0, $freeUnits) as $paise) {
            $discountPaise += Money::ofPaise($paise)->multiplyByBps($discountBps)->paise();
        }

        return new DiscountResult(Money::ofPaise($discountPaise));
    }
}
