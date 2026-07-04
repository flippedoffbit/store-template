<?php

namespace App\Domain\Invoices\Services;

use App\Models\GstInvoiceCounter;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Produces gapless, sequential GST invoice numbers reset every Indian
 * financial year (April–March) — distinct from Order.number, which is a
 * random-suffix identifier and not fit for GST filing.
 */
class GstInvoiceNumberGenerator
{
    public function generate(?CarbonInterface $asOf = null): string
    {
        $asOf ??= now();
        $financialYear = $this->financialYearFor($asOf);

        $sequence = DB::transaction(function () use ($financialYear) {
            $counter = GstInvoiceCounter::query()
                ->where('financial_year', $financialYear)
                ->lockForUpdate()
                ->first();

            if ($counter === null) {
                $counter = GstInvoiceCounter::create(['financial_year' => $financialYear, 'last_sequence' => 0]);
            }

            $counter->increment('last_sequence');

            return $counter->last_sequence;
        });

        return "INV-{$financialYear}-".str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }

    private function financialYearFor(CarbonInterface $date): string
    {
        $year = (int) $date->format('Y');

        return $date->month >= 4
            ? sprintf('%d-%02d', $year, ($year + 1) % 100)
            : sprintf('%d-%02d', $year - 1, $year % 100);
    }
}
