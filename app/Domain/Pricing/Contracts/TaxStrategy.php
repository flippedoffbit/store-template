<?php

namespace App\Domain\Pricing\Contracts;

use App\Domain\Pricing\Tax\TaxBreakdown;
use App\Models\HsnCode;
use App\Models\TaxClass;
use App\Models\TaxZone;
use App\Support\Money;

interface TaxStrategy
{
    /**
     * @param  Money  $amount  the line amount — gross if prices are tax-inclusive, net otherwise
     */
    public function calculate(Money $amount, ?HsnCode $hsnCode, ?TaxClass $taxClass, ?TaxZone $customerZone): TaxBreakdown;
}
