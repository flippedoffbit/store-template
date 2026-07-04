<?php

namespace App\Domain\Pricing\Shipping;

use App\Domain\Pricing\Contracts\ShippingStrategy;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Support\Money;

class CartValueShippingStrategy implements ShippingStrategy
{
    public function __construct(private readonly ShippingRateMatcher $matcher) {}

    public function quote(ShippingZone $zone, ShippingContext $context): ?Money
    {
        return $this->matcher->match(
            $zone->rates,
            $context,
            function (ShippingRate $rate) use ($context) {
                if ($rate->min_cart_paise !== null && $context->cartSubtotal->lessThan($rate->min_cart_paise)) {
                    return false;
                }

                if ($rate->max_cart_paise !== null && $context->cartSubtotal->greaterThan($rate->max_cart_paise)) {
                    return false;
                }

                return true;
            }
        );
    }
}
