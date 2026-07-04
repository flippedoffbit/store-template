<?php

namespace App\Domain\Imports\Services;

use App\Models\ImportSource;
use App\Support\Money;

class PriceRuleCalculator
{
    public function __construct(private readonly CurrencyConversionService $conversion) {}

    /**
     * Converts the source-currency decimal price to INR, then applies
     * `import_sources.price_rule`: `markup_pct` (percentage, e.g. 20 for
     * 20%) and/or `fixed_margin_paise` (flat add), applied in that order.
     */
    public function calculate(string $sourcePriceDecimal, ImportSource $source): Money
    {
        $price = $this->conversion->convert(Money::ofRupees($sourcePriceDecimal), $source->source_currency, 'INR');

        $rule = $source->price_rule ?? [];

        if (isset($rule['markup_pct'])) {
            $bps = (int) round(((float) $rule['markup_pct']) * 100);
            $price = $price->add($price->multiplyByBps($bps));
        }

        if (isset($rule['fixed_margin_paise'])) {
            $price = $price->add(Money::ofPaise((int) $rule['fixed_margin_paise']));
        }

        return $price;
    }
}
