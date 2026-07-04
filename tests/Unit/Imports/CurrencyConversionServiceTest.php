<?php

use App\Domain\Imports\Exceptions\CurrencyRateNotFoundException;
use App\Domain\Imports\Services\CurrencyConversionService;
use App\Models\CurrencyRate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('converts using the latest rate effective on or before now', function () {
    CurrencyRate::factory()->create(['from_currency' => 'USD', 'to_currency' => 'INR', 'rate_bps' => 800000, 'effective_from' => now()->subDays(10)]);
    CurrencyRate::factory()->create(['from_currency' => 'USD', 'to_currency' => 'INR', 'rate_bps' => 830000, 'effective_from' => now()->subDay()]);
    CurrencyRate::factory()->create(['from_currency' => 'USD', 'to_currency' => 'INR', 'rate_bps' => 900000, 'effective_from' => now()->addDay()]);

    $result = (new CurrencyConversionService)->convert(Money::ofRupees('10.00'), 'USD', 'INR');

    expect($result->toRupeesString())->toBe('830.00');
});

test('same currency is a no-op', function () {
    $result = (new CurrencyConversionService)->convert(Money::ofRupees('10.00'), 'INR', 'INR');

    expect($result->toRupeesString())->toBe('10.00');
});

test('throws when no rate is found', function () {
    expect(fn () => (new CurrencyConversionService)->convert(Money::ofRupees('10.00'), 'GBP', 'INR'))
        ->toThrow(CurrencyRateNotFoundException::class);
});
