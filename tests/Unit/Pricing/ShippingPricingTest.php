<?php

use App\Domain\Pricing\Shipping\CartValueShippingStrategy;
use App\Domain\Pricing\Shipping\FlatShippingStrategy;
use App\Domain\Pricing\Shipping\ShippingContext;
use App\Domain\Pricing\Shipping\ShippingRateMatcher;
use App\Domain\Pricing\Shipping\ShippingZoneResolver;
use App\Domain\Pricing\Shipping\WeightShippingStrategy;
use App\Models\ShippingClass;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\ShippingZonePincode;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('resolves a zone by a pincode range and falls back to the pincode-less catch-all zone', function () {
    $specific = ShippingZone::factory()->create(['type' => 'delivery']);
    ShippingZonePincode::factory()->create([
        'shipping_zone_id' => $specific->id,
        'pincode_start' => '400000',
        'pincode_end' => '400999',
    ]);

    $catchAll = ShippingZone::factory()->create(['type' => 'delivery']);

    $resolver = new ShippingZoneResolver;

    expect($resolver->resolveByPincode('400500')->is($specific))->toBeTrue()
        ->and($resolver->resolveByPincode('999999')->is($catchAll))->toBeTrue();
});

test('flat strategy returns the zone rate regardless of weight or cart value', function () {
    $zone = ShippingZone::factory()->create(['strategy' => 'flat']);
    ShippingRate::factory()->create(['shipping_zone_id' => $zone->id, 'rate_paise' => 6900]);

    $context = new ShippingContext(Money::ofPaise(1000000), 50000, null);
    $strategy = new FlatShippingStrategy(new ShippingRateMatcher);

    expect($strategy->quote($zone, $context)->paise())->toBe(6900);
});

test('weight strategy picks the rate row whose weight range matches', function () {
    $zone = ShippingZone::factory()->create(['strategy' => 'weight']);
    ShippingRate::factory()->create([
        'shipping_zone_id' => $zone->id, 'name' => 'Light', 'min_weight_grams' => 0, 'max_weight_grams' => 999, 'rate_paise' => 4000,
    ]);
    ShippingRate::factory()->create([
        'shipping_zone_id' => $zone->id, 'name' => 'Heavy', 'min_weight_grams' => 1000, 'max_weight_grams' => null, 'rate_paise' => 8000,
    ]);

    $strategy = new WeightShippingStrategy(new ShippingRateMatcher);

    expect($strategy->quote($zone, new ShippingContext(Money::zero(), 500, null))->paise())->toBe(4000)
        ->and($strategy->quote($zone, new ShippingContext(Money::zero(), 2000, null))->paise())->toBe(8000);
});

test('cart-value strategy picks the rate row whose cart-value range matches', function () {
    $zone = ShippingZone::factory()->create(['strategy' => 'cart_value']);
    ShippingRate::factory()->create([
        'shipping_zone_id' => $zone->id, 'name' => 'Small cart', 'min_cart_paise' => 0, 'max_cart_paise' => 99999, 'rate_paise' => 5000,
    ]);
    ShippingRate::factory()->create([
        'shipping_zone_id' => $zone->id, 'name' => 'Large cart', 'min_cart_paise' => 100000, 'max_cart_paise' => null, 'rate_paise' => 0,
    ]);

    $strategy = new CartValueShippingStrategy(new ShippingRateMatcher);

    expect($strategy->quote($zone, new ShippingContext(Money::ofPaise(50000), 0, null))->paise())->toBe(5000)
        ->and($strategy->quote($zone, new ShippingContext(Money::ofPaise(150000), 0, null))->paise())->toBe(0);
});

test('a matching shipping-class rate overrides the null-class rate', function () {
    $zone = ShippingZone::factory()->create(['strategy' => 'flat']);
    $fragile = ShippingClass::factory()->create();

    ShippingRate::factory()->create([
        'shipping_zone_id' => $zone->id, 'shipping_class_id' => null, 'rate_paise' => 5000, 'no_class_cost_paise' => 3000,
    ]);
    ShippingRate::factory()->create([
        'shipping_zone_id' => $zone->id, 'shipping_class_id' => $fragile->id, 'rate_paise' => 9000,
    ]);

    $strategy = new FlatShippingStrategy(new ShippingRateMatcher);

    expect($strategy->quote($zone, new ShippingContext(Money::zero(), 0, $fragile->id))->paise())->toBe(9000);
});

test('no_class_cost_paise applies when the cart itself has no shipping class', function () {
    $zone = ShippingZone::factory()->create(['strategy' => 'flat']);

    ShippingRate::factory()->create([
        'shipping_zone_id' => $zone->id, 'shipping_class_id' => null, 'rate_paise' => 5000, 'no_class_cost_paise' => 3000,
    ]);

    $strategy = new FlatShippingStrategy(new ShippingRateMatcher);

    expect($strategy->quote($zone, new ShippingContext(Money::zero(), 0, null))->paise())->toBe(3000);
});

test('an unmatched shipping class falls back to the null-class base rate', function () {
    $zone = ShippingZone::factory()->create(['strategy' => 'flat']);
    $otherClass = ShippingClass::factory()->create();

    ShippingRate::factory()->create([
        'shipping_zone_id' => $zone->id, 'shipping_class_id' => null, 'rate_paise' => 5000, 'no_class_cost_paise' => 3000,
    ]);

    $strategy = new FlatShippingStrategy(new ShippingRateMatcher);

    expect($strategy->quote($zone, new ShippingContext(Money::zero(), 0, $otherClass->id))->paise())->toBe(5000);
});
