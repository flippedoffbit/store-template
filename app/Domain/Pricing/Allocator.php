<?php

namespace App\Domain\Pricing;

class Allocator
{
    /**
     * Splits $totalPaise across $weights proportionally using the
     * largest-remainder method, so the shares always sum to exactly
     * $totalPaise — naive proportional division can silently lose or gain
     * paise to rounding, which is unacceptable for a discount allocation
     * that feeds into tax calculation.
     *
     * @param  array<int|string, int>  $weights  non-negative weights (e.g. line subtotals in paise)
     * @return array<int|string, int> shares keyed the same as $weights
     */
    public static function proRata(int $totalPaise, array $weights): array
    {
        $sum = array_sum($weights);

        if ($sum <= 0 || $totalPaise === 0) {
            return array_map(fn () => 0, $weights);
        }

        $shares = [];
        $remainders = [];
        $allocated = 0;

        foreach ($weights as $key => $weight) {
            $product = $totalPaise * $weight;
            $share = intdiv($product, $sum);
            $shares[$key] = $share;
            $remainders[$key] = $product - $share * $sum;
            $allocated += $share;
        }

        $remaining = $totalPaise - $allocated;

        arsort($remainders);
        foreach (array_keys($remainders) as $key) {
            if ($remaining <= 0) {
                break;
            }
            $shares[$key]++;
            $remaining--;
        }

        return $shares;
    }
}
