<?php

namespace App\Domain\Subscriptions\Services;

use App\Support\Money;
use Carbon\Carbon;
use InvalidArgumentException;

class ProrationCalculator
{
    /**
     * The portion of $price attributable to the time remaining in
     * [$periodStart, $periodEnd] as of $asOf. $asOf is clamped into the
     * period, so a date past periodEnd prorates to zero and one before
     * periodStart prorates to the full price.
     */
    public function prorate(Money $price, Carbon $periodStart, Carbon $periodEnd, Carbon $asOf): Money
    {
        $totalSeconds = $periodStart->diffInSeconds($periodEnd);

        if ($totalSeconds <= 0) {
            throw new InvalidArgumentException('periodEnd must be after periodStart.');
        }

        $clampedAsOf = match (true) {
            $asOf->lt($periodStart) => $periodStart->copy(),
            $asOf->gt($periodEnd) => $periodEnd->copy(),
            default => $asOf->copy(),
        };

        $remainingSeconds = $clampedAsOf->diffInSeconds($periodEnd);
        $bps = intdiv($remainingSeconds * 10000 + intdiv($totalSeconds, 2), $totalSeconds);

        return $price->multiplyByBps($bps);
    }
}
