<?php

use App\Domain\Pricing\Currency\CurrencyConverter;
use App\Models\Currency;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the base currency passes through unchanged', function () {
    $inr = Currency::factory()->create();

    expect((new CurrencyConverter)->convert(Money::ofPaise(123456), $inr))->toBe(123456);
});

test('a non-base currency converts using rate_to_base_bps with half-up rounding', function () {
    $usd = Currency::factory()->usd()->create();

    expect((new CurrencyConverter)->convert(Money::ofPaise(1000000), $usd))->toBe(12000)
        ->and((new CurrencyConverter)->convert(Money::ofPaise(333), $usd))->toBe(4);
});

test('format renders the symbol, thousands grouping, and two decimals', function () {
    $usd = Currency::factory()->usd()->create();

    expect((new CurrencyConverter)->format(123456, $usd))->toBe('$1,234.56');
});
