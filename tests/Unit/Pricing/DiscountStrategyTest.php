<?php

use App\Domain\Pricing\Discounts\BogoDiscountStrategy;
use App\Domain\Pricing\Discounts\EligibleLine;
use App\Domain\Pricing\Discounts\FixedDiscountStrategy;
use App\Domain\Pricing\Discounts\FreeShippingDiscountStrategy;
use App\Domain\Pricing\Discounts\PercentageDiscountStrategy;
use App\Models\Coupon;
use App\Models\CouponTarget;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('percentage discount is capped by max_discount_paise', function () {
    $coupon = Coupon::factory()->create([
        'type' => 'percentage',
        'value' => 2000, // 20%
        'applies_to' => 'cart',
        'max_discount_paise' => 5000,
    ]);
    $lines = [
        new EligibleLine(1, 1, [], 2, Money::ofPaise(50000), false), // subtotal 100000, 20% = 20000
    ];

    $result = (new PercentageDiscountStrategy)->apply($coupon, $lines);

    expect($result->discountAmount->paise())->toBe(5000);
});

test('fixed discount never exceeds the eligible subtotal', function () {
    $coupon = Coupon::factory()->create(['type' => 'fixed', 'value' => 100000, 'applies_to' => 'cart']);
    $lines = [new EligibleLine(1, 1, [], 1, Money::ofPaise(50000), false)];

    $result = (new FixedDiscountStrategy)->apply($coupon, $lines);

    expect($result->discountAmount->paise())->toBe(50000);
});

test('free-shipping coupons carry no monetary discount but flag free shipping', function () {
    $coupon = Coupon::factory()->create(['type' => 'free_shipping', 'value' => 0, 'applies_to' => 'cart']);

    $result = (new FreeShippingDiscountStrategy)->apply($coupon, []);

    expect($result->discountAmount->isZero())->toBeTrue()
        ->and($result->freeShipping)->toBeTrue();
});

test('BOGO discounts the cheapest free units across a mixed-price cart', function () {
    $coupon = Coupon::factory()->create([
        'type' => 'fixed',
        'value' => 0,
        'applies_to' => 'cart',
        'bogo_config' => ['buy_quantity' => 2, 'get_quantity' => 1, 'discount_bps' => 10000],
    ]);
    $lines = [
        new EligibleLine(1, 1, [], 3, Money::ofPaise(100000), false), // 3 units @ 1000
        new EligibleLine(2, 2, [], 3, Money::ofPaise(50000), false),  // 3 units @ 500
    ];
    // 6 units total, bundle size 3 (buy 2 get 1) -> 2 free units, cheapest two @500 each

    $result = (new BogoDiscountStrategy)->apply($coupon, $lines);

    expect($result->discountAmount->paise())->toBe(100000);
});

test('applies_to scoping via coupon_targets restricts the eligible lines', function () {
    $coupon = Coupon::factory()->create(['type' => 'percentage', 'value' => 5000, 'applies_to' => 'product']);
    CouponTarget::factory()->create(['coupon_id' => $coupon->id, 'target_type' => 'product', 'target_id' => 42]);

    $lines = [
        new EligibleLine(42, 42, [], 1, Money::ofPaise(10000), false),
        new EligibleLine(99, 99, [], 1, Money::ofPaise(20000), false),
    ];

    $result = (new PercentageDiscountStrategy)->apply($coupon, $lines);

    expect($result->discountAmount->paise())->toBe(5000);
});

test('exclude_sale_items drops sale lines from the eligible base', function () {
    $coupon = Coupon::factory()->create(['type' => 'percentage', 'value' => 10000, 'applies_to' => 'cart', 'exclude_sale_items' => true]);

    $lines = [
        new EligibleLine(1, 1, [], 1, Money::ofPaise(10000), true),
        new EligibleLine(2, 2, [], 1, Money::ofPaise(20000), false),
    ];

    $result = (new PercentageDiscountStrategy)->apply($coupon, $lines);

    expect($result->discountAmount->paise())->toBe(20000);
});
