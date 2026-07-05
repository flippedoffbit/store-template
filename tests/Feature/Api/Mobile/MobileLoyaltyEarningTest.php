<?php

use App\Enums\OrderStatus;
use App\Models\LoyaltyRule;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('a signup rule awards points to every new user', function () {
    LoyaltyRule::create(['event' => 'signup', 'fixed_points' => 100, 'is_active' => true]);

    $user = User::factory()->create();

    expect($user->fresh()->loyaltyAccount?->points_balance)->toBe(100);
});

test('no points are awarded when no active rule matches', function () {
    $user = User::factory()->create();

    expect($user->fresh()->loyaltyAccount)->toBeNull();
});

test('paying an order awards spend-based points once (idempotent)', function () {
    // 10000 paise per point → ₹100 = 1 point; on a ₹1000 order that's 10 points.
    LoyaltyRule::create(['event' => 'order_paid', 'points_per_paise' => 10000, 'fixed_points' => 0, 'is_active' => true]);

    $user = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $user->id, 'status' => OrderStatus::Pending, 'grand_total_paise' => 100000]);

    $order->update(['status' => OrderStatus::Paid]);
    expect($user->fresh()->loyaltyAccount->points_balance)->toBe(10);

    // Status churn must not double-award (order-level idempotency).
    $order->update(['status' => OrderStatus::Processing]);
    $order->update(['status' => OrderStatus::Paid]);
    expect($user->fresh()->loyaltyAccount->points_balance)->toBe(10);
});

test('an inactive rule awards nothing', function () {
    LoyaltyRule::create(['event' => 'order_paid', 'points_per_paise' => 10000, 'is_active' => false]);

    $user = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $user->id, 'status' => OrderStatus::Pending, 'grand_total_paise' => 100000]);
    $order->update(['status' => OrderStatus::Paid]);

    expect($user->fresh()->loyaltyAccount)->toBeNull();
});

test('submitting a review awards points', function () {
    LoyaltyRule::create(['event' => 'review_submitted', 'fixed_points' => 25, 'is_active' => true]);

    $user = User::factory()->create();
    Review::factory()->create(['user_id' => $user->id]);

    expect($user->fresh()->loyaltyAccount->points_balance)->toBe(25);
});

test('earned points can then be redeemed to the wallet end-to-end', function () {
    LoyaltyRule::create(['event' => 'signup', 'fixed_points' => 500, 'is_active' => true]);
    $user = User::factory()->create();

    Sanctum::actingAs($user);
    $this->postJson('/api/mobile/v1/loyalty/redeem', ['points' => 500])
        ->assertOk()
        ->assertJsonPath('credited.paise', 5000); // 500 pts * 10 paise
});
