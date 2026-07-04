<?php

namespace App\Domain\Pricing\Currency;

use App\Models\Currency;
use App\Support\Money;

/**
 * Converts INR (the base/settlement currency) into minor units of a display
 * currency for storefront display. Display only — settlement always stays
 * in INR paise, per BUILD_PLAN.md §4.20.
 *
 * `rate_to_base_bps` is the exchange rate FROM the base currency TO this
 * one, in basis points (e.g. USD at ~83 INR/USD -> 120bps, since ₹1 ≈ $0.012).
 */
class CurrencyConverter
{
    public function convert(Money $amountInBaseInr, Currency $target): int
    {
        if ($target->is_base) {
            return $amountInBaseInr->paise();
        }

        $paise = $amountInBaseInr->paise();
        $rateBps = $target->rate_to_base_bps;

        $sign = $paise < 0 ? -1 : 1;
        $product = abs($paise) * $rateBps;
        $rounded = intdiv($product * 2 + 10000, 20000);

        return $sign * $rounded;
    }

    public function format(int $minorUnits, Currency $target): string
    {
        $sign = $minorUnits < 0 ? '-' : '';
        $absMinor = abs($minorUnits);
        $whole = intdiv($absMinor, 100);
        $fraction = $absMinor % 100;

        return sprintf('%s%s%s.%02d', $sign, $target->symbol, $this->groupThousands((string) $whole), $fraction);
    }

    /**
     * International 3-digit grouping (e.g. "1234567" -> "1,234,567") —
     * deliberately not App\Support\Money's Indian-digit grouping, which is
     * INR-specific.
     */
    private function groupThousands(string $digits): string
    {
        return strrev(implode(',', str_split(strrev($digits), 3)));
    }
}
