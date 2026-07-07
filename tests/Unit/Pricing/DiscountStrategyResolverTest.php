<?php

use App\Domain\Pricing\Discounts\BogoDiscountStrategy;
use App\Domain\Pricing\Discounts\DiscountStrategyResolver;
use App\Domain\Pricing\Discounts\FixedDiscountStrategy;
use App\Domain\Pricing\Discounts\FreeShippingDiscountStrategy;
use App\Domain\Pricing\Discounts\PercentageDiscountStrategy;
use App\Enums\CouponType;
use App\Models\Coupon;

test('a percentage coupon resolves to the percentage strategy', function () {
    $coupon = new Coupon(['type' => CouponType::Percentage]);

    expect(app(DiscountStrategyResolver::class)->resolve($coupon))
        ->toBeInstanceOf(PercentageDiscountStrategy::class);
});

test('a fixed coupon resolves to the fixed strategy', function () {
    $coupon = new Coupon(['type' => CouponType::Fixed]);

    expect(app(DiscountStrategyResolver::class)->resolve($coupon))
        ->toBeInstanceOf(FixedDiscountStrategy::class);
});

test('a free-shipping coupon resolves to the free-shipping strategy', function () {
    $coupon = new Coupon(['type' => CouponType::FreeShipping]);

    expect(app(DiscountStrategyResolver::class)->resolve($coupon))
        ->toBeInstanceOf(FreeShippingDiscountStrategy::class);
});

test('a coupon with bogo config resolves to bogo regardless of type', function () {
    $coupon = new Coupon([
        'type' => CouponType::Percentage,
        'bogo_config' => ['buy' => 2, 'get' => 1],
    ]);

    expect(app(DiscountStrategyResolver::class)->resolve($coupon))
        ->toBeInstanceOf(BogoDiscountStrategy::class);
});

test('an empty bogo config falls through to the type strategy', function () {
    $coupon = new Coupon(['type' => CouponType::Fixed, 'bogo_config' => []]);

    expect(app(DiscountStrategyResolver::class)->resolve($coupon))
        ->toBeInstanceOf(FixedDiscountStrategy::class);
});
