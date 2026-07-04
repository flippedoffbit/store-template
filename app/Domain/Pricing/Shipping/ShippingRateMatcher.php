<?php

namespace App\Domain\Pricing\Shipping;

use App\Models\ShippingRate;
use App\Support\Money;
use Closure;
use Illuminate\Support\Collection;

/**
 * Picks the single best-matching ShippingRate row for a zone: an optional
 * range filter (weight or cart-value) narrows candidates first, then a row
 * whose shipping_class_id matches the cart's class wins; otherwise the
 * null-class row applies, using its no_class_cost_paise when the cart itself
 * has no shipping class.
 */
class ShippingRateMatcher
{
    /**
     * @param  Collection<int, ShippingRate>  $rates
     */
    public function match(Collection $rates, ShippingContext $context, ?Closure $rangeFilter = null): ?Money
    {
        $candidates = $rangeFilter !== null ? $rates->filter($rangeFilter) : $rates;

        if ($candidates->isEmpty()) {
            return null;
        }

        if ($context->shippingClassId !== null) {
            $classMatch = $candidates->firstWhere('shipping_class_id', $context->shippingClassId);
            if ($classMatch !== null) {
                return $classMatch->rate_paise;
            }
        }

        $noClassRow = $candidates->firstWhere('shipping_class_id', null);
        if ($noClassRow !== null) {
            if ($context->shippingClassId === null && $noClassRow->no_class_cost_paise !== null) {
                return $noClassRow->no_class_cost_paise;
            }

            return $noClassRow->rate_paise;
        }

        return $candidates->first()->rate_paise;
    }
}
