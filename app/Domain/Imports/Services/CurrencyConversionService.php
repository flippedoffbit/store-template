<?php

namespace App\Domain\Imports\Services;

use App\Domain\Imports\Exceptions\CurrencyRateNotFoundException;
use App\Models\CurrencyRate;
use App\Support\Money;
use Carbon\CarbonInterface;

class CurrencyConversionService
{
    /**
     * `rate_bps` is target-currency-per-source-currency scaled ×10000, e.g.
     * 830000 = 83.00 INR per USD — so multiplyByBps() (which itself divides
     * by 10000) yields the correctly-scaled target amount directly.
     */
    public function convert(Money $amount, string $from, string $to, ?CarbonInterface $asOf = null): Money
    {
        if ($from === $to) {
            return $amount;
        }

        $rate = CurrencyRate::query()
            ->where('from_currency', $from)
            ->where('to_currency', $to)
            ->where('effective_from', '<=', $asOf ?? now())
            ->orderByDesc('effective_from')
            ->first();

        if ($rate === null) {
            $asOfDate = ($asOf ?? now())->toDateString();

            throw new CurrencyRateNotFoundException("No currency rate {$from}->{$to} effective on or before {$asOfDate}.");
        }

        return $amount->multiplyByBps($rate->rate_bps);
    }
}
