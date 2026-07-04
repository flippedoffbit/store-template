<?php

use App\Domain\Subscriptions\Exceptions\IllegalSubscriptionTransitionException;
use App\Domain\Subscriptions\StateMachine\SubscriptionStateMachine;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function subscriptionMachine(): SubscriptionStateMachine
{
    return new SubscriptionStateMachine;
}

test('trialing converts to active', function () {
    $subscription = Subscription::factory()->create(['status' => 'trialing']);

    $result = subscriptionMachine()->transition($subscription, SubscriptionStatus::Active);

    expect($result->status)->toBe(SubscriptionStatus::Active);
});

test('active can move to past_due, paused, cancelled, or expired', function (string $to) {
    $subscription = Subscription::factory()->create(['status' => 'active']);

    $result = subscriptionMachine()->transition($subscription, SubscriptionStatus::from($to));

    expect($result->status->value)->toBe($to);
})->with(['past_due', 'paused', 'cancelled', 'expired']);

test('cancelling sets cancelled_at', function () {
    $subscription = Subscription::factory()->create(['status' => 'active', 'cancelled_at' => null]);

    $result = subscriptionMachine()->transition($subscription, SubscriptionStatus::Cancelled);

    expect($result->cancelled_at)->not->toBeNull();
});

test('terminal states accept no further transitions', function (string $terminal) {
    $subscription = Subscription::factory()->create(['status' => $terminal]);

    expect(fn () => subscriptionMachine()->transition($subscription, SubscriptionStatus::Active))
        ->toThrow(IllegalSubscriptionTransitionException::class);
})->with(['cancelled', 'expired']);

test('paused cannot go directly to past_due', function () {
    $subscription = Subscription::factory()->create(['status' => 'paused']);

    expect(fn () => subscriptionMachine()->transition($subscription, SubscriptionStatus::PastDue))
        ->toThrow(IllegalSubscriptionTransitionException::class);
});

test('transitioning to the current status is a no-op', function () {
    $subscription = Subscription::factory()->create(['status' => 'active']);

    $result = subscriptionMachine()->transition($subscription, SubscriptionStatus::Active);

    expect($result->is($subscription))->toBeTrue();
});
