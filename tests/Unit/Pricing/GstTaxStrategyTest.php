<?php

use App\Domain\Pricing\Tax\GstTaxStrategy;
use App\Domain\Pricing\Tax\TaxZoneResolver;
use App\Models\HsnCode;
use App\Models\Setting;
use App\Models\TaxClass;
use App\Models\TaxRateOverride;
use App\Models\TaxZone;
use App\Support\Money;
use App\Support\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function gstStrategy(): GstTaxStrategy
{
    $settings = new StoreSettings;

    return new GstTaxStrategy($settings, new TaxZoneResolver($settings));
}

test('intra-state tax splits evenly into CGST and SGST', function () {
    $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
    $homeZone = TaxZone::factory()->create(['state_code' => '27']);

    $breakdown = gstStrategy()->calculate(Money::ofPaise(100000), $hsn, null, $homeZone);

    expect($breakdown->rateBps)->toBe(1800)
        ->and($breakdown->cgst->paise())->toBe(9000)
        ->and($breakdown->sgst->paise())->toBe(9000)
        ->and($breakdown->igst->paise())->toBe(0)
        ->and($breakdown->taxableAmount->paise())->toBe(100000)
        ->and($breakdown->taxTotal()->paise())->toBe(18000);
});

test('an odd-paise tax amount rounds the CGST half up so CGST+SGST sums exactly', function () {
    $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
    $homeZone = TaxZone::factory()->create(['state_code' => '27']);

    // 561 paise * 18% = 101.0(0..) paise of tax after Money's own half-up rounding.
    $breakdown = gstStrategy()->calculate(Money::ofPaise(561), $hsn, null, $homeZone);

    expect($breakdown->taxTotal()->paise())->toBe(101)
        ->and($breakdown->cgst->paise())->toBe(51)
        ->and($breakdown->sgst->paise())->toBe(50);
});

test('inter-state tax is charged entirely as IGST', function () {
    $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
    TaxZone::factory()->create(['state_code' => '27']); // home
    $otherZone = TaxZone::factory()->create(['state_code' => '29']);

    $breakdown = gstStrategy()->calculate(Money::ofPaise(100000), $hsn, null, $otherZone);

    expect($breakdown->cgst->paise())->toBe(0)
        ->and($breakdown->sgst->paise())->toBe(0)
        ->and($breakdown->igst->paise())->toBe(18000);
});

test('a zero-rated tax class overrides the HSN rate to 0', function () {
    $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
    $zero = TaxClass::factory()->create(['name' => 'Zero', 'slug' => 'zero']);
    $zone = TaxZone::factory()->create(['state_code' => '27']);

    $breakdown = gstStrategy()->calculate(Money::ofPaise(100000), $hsn, $zero, $zone);

    expect($breakdown->rateBps)->toBe(0)
        ->and($breakdown->taxTotal()->paise())->toBe(0);
});

test('a tax rate override takes precedence over the HSN default, most recent effective_from wins', function () {
    $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
    $zone = TaxZone::factory()->create(['state_code' => '27']);

    TaxRateOverride::factory()->create([
        'hsn_code_id' => $hsn->id,
        'tax_zone_id' => $zone->id,
        'rate_bps' => 500,
        'effective_from' => now()->subDays(30)->toDateString(),
    ]);
    TaxRateOverride::factory()->create([
        'hsn_code_id' => $hsn->id,
        'tax_zone_id' => $zone->id,
        'rate_bps' => 900,
        'effective_from' => now()->subDay()->toDateString(),
    ]);

    $breakdown = gstStrategy()->calculate(Money::ofPaise(100000), $hsn, null, $zone);

    expect($breakdown->rateBps)->toBe(900);
});

test('tax-inclusive prices extract the net taxable amount from the gross', function () {
    Setting::create(['group' => 'tax', 'key' => 'prices_include_tax', 'value' => true]);

    $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
    $zone = TaxZone::factory()->create(['state_code' => '27']);

    $breakdown = gstStrategy()->calculate(Money::ofPaise(118000), $hsn, null, $zone);

    expect($breakdown->taxableAmount->paise())->toBe(100000)
        ->and($breakdown->taxTotal()->paise())->toBe(18000)
        ->and($breakdown->cgst->paise())->toBe(9000)
        ->and($breakdown->sgst->paise())->toBe(9000);
});

test('an unresolved customer zone falls back to home-state CGST/SGST splitting', function () {
    $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);

    $breakdown = gstStrategy()->calculate(Money::ofPaise(100000), $hsn, null, null);

    expect($breakdown->cgst->paise())->toBe(9000)
        ->and($breakdown->sgst->paise())->toBe(9000)
        ->and($breakdown->igst->paise())->toBe(0);
});
