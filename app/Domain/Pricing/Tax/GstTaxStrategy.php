<?php

namespace App\Domain\Pricing\Tax;

use App\Domain\Pricing\Contracts\TaxStrategy;
use App\Models\HsnCode;
use App\Models\TaxClass;
use App\Models\TaxRateOverride;
use App\Models\TaxZone;
use App\Support\Money;
use App\Support\StoreSettings;

/**
 * Indian GST: CGST+SGST split in half for intra-state sales, full IGST for
 * inter-state. A customer zone that can't be resolved yet (e.g. cart page,
 * before a shipping address is known) is treated as the home state, matching
 * how Indian storefronts show a single combined GST rate pre-checkout.
 */
class GstTaxStrategy implements TaxStrategy
{
    public function __construct(
        private readonly StoreSettings $settings,
        private readonly TaxZoneResolver $zoneResolver,
    ) {}

    public function calculate(Money $amount, ?HsnCode $hsnCode, ?TaxClass $taxClass, ?TaxZone $customerZone): TaxBreakdown
    {
        $rateBps = $this->resolveRateBps($hsnCode, $taxClass, $customerZone);

        [$taxable, $tax] = $this->settings->pricesIncludeTax()
            ? $this->extractInclusive($amount, $rateBps)
            : [$amount, $amount->multiplyByBps($rateBps)];

        if ($tax->isZero()) {
            return new TaxBreakdown($rateBps, $taxable, Money::zero(), Money::zero(), Money::zero());
        }

        $isIntraState = $customerZone === null || $this->zoneResolver->isHomeState($customerZone);

        if ($isIntraState) {
            $cgst = Money::ofPaise(intdiv($tax->paise() + 1, 2));
            $sgst = $tax->subtract($cgst);

            return new TaxBreakdown($rateBps, $taxable, $cgst, $sgst, Money::zero());
        }

        return new TaxBreakdown($rateBps, $taxable, Money::zero(), Money::zero(), $tax);
    }

    private function resolveRateBps(?HsnCode $hsnCode, ?TaxClass $taxClass, ?TaxZone $zone): int
    {
        if ($taxClass !== null && in_array($taxClass->slug, ['zero', 'exempt'], true)) {
            return 0;
        }

        if ($hsnCode === null) {
            return 0;
        }

        if ($zone !== null) {
            $override = TaxRateOverride::query()
                ->where('hsn_code_id', $hsnCode->id)
                ->where('tax_zone_id', $zone->id)
                ->where('effective_from', '<=', now()->toDateString())
                ->orderByDesc('effective_from')
                ->first();

            if ($override !== null) {
                return $override->rate_bps;
            }
        }

        return $hsnCode->gst_rate_bps;
    }

    /**
     * @return array{0: Money, 1: Money} [net taxable amount, tax amount]
     */
    private function extractInclusive(Money $gross, int $rateBps): array
    {
        if ($rateBps === 0) {
            return [$gross, Money::zero()];
        }

        $denominator = 10000 + $rateBps;
        $grossPaise = $gross->paise();
        $netPaise = intdiv($grossPaise * 10000 + intdiv($denominator, 2), $denominator);
        $net = Money::ofPaise($netPaise);

        return [$net, $gross->subtract($net)];
    }
}
