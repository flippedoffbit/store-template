<?php

namespace App\Domain\Pricing\Shipping;

use App\Domain\Pricing\Contracts\ShippingStrategy;
use App\Models\ShippingZone;
use App\Support\Money;

class FlatShippingStrategy implements ShippingStrategy
{
    public function __construct(private readonly ShippingRateMatcher $matcher) {}

    public function quote(ShippingZone $zone, ShippingContext $context): ?Money
    {
        return $this->matcher->match($zone->rates, $context);
    }
}
