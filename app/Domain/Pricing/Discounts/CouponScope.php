<?php

namespace App\Domain\Pricing\Discounts;

use App\Enums\CouponAppliesTo;
use App\Models\Coupon;

/**
 * Narrows a cart's lines down to the ones a coupon's discount actually
 * applies to: `applies_to`/`coupon_targets` scoping, then dropping sale
 * items when the coupon excludes them.
 */
class CouponScope
{
    /**
     * @param  EligibleLine[]  $lines
     * @return EligibleLine[]
     */
    public static function eligibleLines(Coupon $coupon, array $lines): array
    {
        if ($coupon->exclude_sale_items) {
            $lines = array_values(array_filter($lines, fn (EligibleLine $line) => ! $line->isOnSale));
        }

        if ($coupon->applies_to === CouponAppliesTo::Cart) {
            return $lines;
        }

        $targetIds = $coupon->targets()->pluck('target_id')->all();

        if (empty($targetIds)) {
            return $lines;
        }

        return array_values(array_filter($lines, function (EligibleLine $line) use ($coupon, $targetIds) {
            if ($coupon->applies_to === CouponAppliesTo::Product) {
                return in_array($line->productId, $targetIds, true) || in_array($line->variantId, $targetIds, true);
            }

            if ($coupon->applies_to === CouponAppliesTo::Category) {
                return count(array_intersect($line->categoryIds, $targetIds)) > 0;
            }

            return true;
        }));
    }
}
