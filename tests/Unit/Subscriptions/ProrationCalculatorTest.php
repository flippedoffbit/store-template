<?php

use App\Domain\Subscriptions\Services\ProrationCalculator;
use App\Support\Money;
use Carbon\Carbon;

function calculator(): ProrationCalculator
{
    return new ProrationCalculator;
}

test('at period start, the full price remains', function () {
    $start = Carbon::parse('2026-01-01 00:00:00');
    $end = Carbon::parse('2026-01-31 00:00:00');

    $amount = calculator()->prorate(Money::ofPaise(30000), $start, $end, $start);

    expect($amount->paise())->toBe(30000);
});

test('at period end, nothing remains', function () {
    $start = Carbon::parse('2026-01-01 00:00:00');
    $end = Carbon::parse('2026-01-31 00:00:00');

    $amount = calculator()->prorate(Money::ofPaise(30000), $start, $end, $end);

    expect($amount->paise())->toBe(0);
});

test('exactly halfway through, half the price remains', function () {
    $start = Carbon::parse('2026-01-01 00:00:00');
    $end = Carbon::parse('2026-01-31 00:00:00');
    $midpoint = Carbon::parse('2026-01-16 00:00:00');

    $amount = calculator()->prorate(Money::ofPaise(30000), $start, $end, $midpoint);

    expect($amount->paise())->toBe(15000);
});

test('a date before periodStart clamps to the full price', function () {
    $start = Carbon::parse('2026-01-01 00:00:00');
    $end = Carbon::parse('2026-01-31 00:00:00');

    $amount = calculator()->prorate(Money::ofPaise(30000), $start, $end, $start->copy()->subDay());

    expect($amount->paise())->toBe(30000);
});

test('a date past periodEnd clamps to zero', function () {
    $start = Carbon::parse('2026-01-01 00:00:00');
    $end = Carbon::parse('2026-01-31 00:00:00');

    $amount = calculator()->prorate(Money::ofPaise(30000), $start, $end, $end->copy()->addDay());

    expect($amount->paise())->toBe(0);
});

test('an invalid period throws', function () {
    $start = Carbon::parse('2026-01-31 00:00:00');
    $end = Carbon::parse('2026-01-01 00:00:00');

    expect(fn () => calculator()->prorate(Money::ofPaise(30000), $start, $end, $start))
        ->toThrow(InvalidArgumentException::class);
});
