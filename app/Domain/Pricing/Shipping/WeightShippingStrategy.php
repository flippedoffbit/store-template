<?php

namespace App\Domain\Pricing\Shipping;

use App\Domain\Pricing\Contracts\ShippingStrategy;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Support\Money;

class WeightShippingStrategy implements ShippingStrategy
{
    public function __construct(private readonly ShippingRateMatcher $matcher) {}

    public function quote(ShippingZone $zone, ShippingContext $context): ?Money
    {
        return $this->matcher->match(
            $zone->rates,
            $context,
            function (ShippingRate $rate) use ($context) {
                $weight = $context->totalWeightGrams;

                if ($rate->min_weight_grams !== null && $weight < $rate->min_weight_grams) {
                    return false;
                }

                if ($rate->max_weight_grams !== null && $weight > $rate->max_weight_grams) {
                    return false;
                }

                return true;
            }
        );
    }
}
