<?php

use App\Domain\Pricing\Discounts\CouponEligibilityChecker;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function checker(): CouponEligibilityChecker
{
    return new CouponEligibilityChecker;
}

test('an expired coupon is rejected', function () {
    $coupon = Coupon::factory()->create(['expires_at' => now()->subDay()]);

    $result = checker()->check($coupon, [], Money::ofPaise(100000), null);

    expect($result->eligible)->toBeFalse()
        ->and($result->reason)->toBe('expired');
});

test('a coupon that has not started yet is rejected', function () {
    $coupon = Coupon::factory()->create(['starts_at' => now()->addDay()]);

    $result = checker()->check($coupon, [], Money::ofPaise(100000), null);

    expect($result->reason)->toBe('not_started');
});

test('a cart below the minimum subtotal is rejected', function () {
    $coupon = Coupon::factory()->create(['min_cart_subtotal_paise' => 100000]);

    $result = checker()->check($coupon, [], Money::ofPaise(50000), null);

    expect($result->reason)->toBe('below_min_cart_subtotal');
});

test('a coupon at its global usage limit is rejected', function () {
    $coupon = Coupon::factory()->create(['usage_limit_global' => 5, 'used_count' => 5]);

    $result = checker()->check($coupon, [], Money::ofPaise(100000), null);

    expect($result->reason)->toBe('global_usage_limit_reached');
});

test('a user at their per-user usage limit is rejected', function () {
    $user = User::factory()->create();
    $coupon = Coupon::factory()->create(['usage_limit_per_user' => 1]);
    $order = Order::factory()->create(['user_id' => $user->id]);

    CouponRedemption::create([
        'coupon_id' => $coupon->id,
        'user_id' => $user->id,
        'order_id' => $order->id,
        'discount_paise' => 1000,
        'redeemed_at' => now(),
    ]);

    $result = checker()->check($coupon, [], Money::ofPaise(100000), $user);

    expect($result->reason)->toBe('per_user_usage_limit_reached');
});

test('first-order-only coupons are rejected for a user with a prior order', function () {
    $user = User::factory()->create();
    Order::factory()->create(['user_id' => $user->id]);
    $coupon = Coupon::factory()->create(['first_order_only' => true]);

    $result = checker()->check($coupon, [], Money::ofPaise(100000), $user);

    expect($result->reason)->toBe('not_first_order');
});

test('an individual-use coupon already applied blocks combining with another', function () {
    $individualUse = Coupon::factory()->create(['is_individual_use' => true, 'is_stackable' => false]);
    $other = Coupon::factory()->create(['is_stackable' => true]);

    $result = checker()->check($other, [], Money::ofPaise(100000), null, [$individualUse]);

    expect($result->reason)->toBe('individual_use_conflict');
});

test('two stackable, non-individual-use coupons combine fine', function () {
    $first = Coupon::factory()->create(['is_stackable' => true, 'is_individual_use' => false]);
    $second = Coupon::factory()->create(['is_stackable' => true, 'is_individual_use' => false]);

    $result = checker()->check($second, [], Money::ofPaise(100000), null, [$first]);

    expect($result->eligible)->toBeTrue();
});

test('a non-stackable coupon cannot be combined with another already applied', function () {
    $first = Coupon::factory()->create(['is_stackable' => false, 'is_individual_use' => false]);
    $second = Coupon::factory()->create(['is_stackable' => true, 'is_individual_use' => false]);

    $result = checker()->check($second, [], Money::ofPaise(100000), null, [$first]);

    expect($result->reason)->toBe('not_stackable');
});

test('email restrictions reject non-matching users and allow matching ones', function () {
    $coupon = Coupon::factory()->create(['email_restrictions' => ['vip@example.com']]);
    $stranger = User::factory()->create(['email' => 'someone@example.com']);
    $vip = User::factory()->create(['email' => 'vip@example.com']);

    expect(checker()->check($coupon, [], Money::ofPaise(100000), $stranger)->reason)->toBe('email_not_allowed')
        ->and(checker()->check($coupon, [], Money::ofPaise(100000), $vip)->eligible)->toBeTrue();
});
