<?php

namespace App\Domain\Pricing\Contracts;

use App\Domain\Pricing\Shipping\ShippingContext;
use App\Models\ShippingZone;
use App\Support\Money;

interface ShippingStrategy
{
    /**
     * Null means the zone has no rate row that matches — caller decides the fallback.
     */
    public function quote(ShippingZone $zone, ShippingContext $context): ?Money;
}
