<?php

use App\Domain\Imports\Services\PriceRuleCalculator;
use App\Models\CurrencyRate;
use App\Models\ImportSource;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    CurrencyRate::factory()->create(['from_currency' => 'USD', 'to_currency' => 'INR', 'rate_bps' => 830000, 'effective_from' => now()->subDay()]);
});

test('applies a markup percentage on top of the converted price', function () {
    $source = ImportSource::factory()->make(['source_currency' => 'USD', 'price_rule' => ['markup_pct' => 20]]);

    $price = app(PriceRuleCalculator::class)->calculate('10.00', $source);

    expect($price->toRupeesString())->toBe('996.00'); // 10 USD -> 830.00 INR, +20% = 996.00
});

test('applies a fixed margin in paise on top of the converted price', function () {
    $source = ImportSource::factory()->make(['source_currency' => 'USD', 'price_rule' => ['fixed_margin_paise' => 5000]]);

    $price = app(PriceRuleCalculator::class)->calculate('10.00', $source);

    expect($price->toRupeesString())->toBe('880.00'); // 830.00 + 50.00
});

test('composes markup_pct and fixed_margin_paise when both are set', function () {
    $source = ImportSource::factory()->make(['source_currency' => 'USD', 'price_rule' => ['markup_pct' => 20, 'fixed_margin_paise' => 5000]]);

    $price = app(PriceRuleCalculator::class)->calculate('10.00', $source);

    expect($price->toRupeesString())->toBe('1046.00'); // 830 -> 996 (+20%) -> 1046 (+50.00)
});

test('with no price rule set, only currency conversion applies', function () {
    $source = ImportSource::factory()->make(['source_currency' => 'USD', 'price_rule' => []]);

    $price = app(PriceRuleCalculator::class)->calculate('10.00', $source);

    expect($price->toRupeesString())->toBe('830.00');
});
