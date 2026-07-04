<?php

use App\Domain\Subscriptions\Exceptions\SubscriptionsDisabledException;
use App\Domain\Subscriptions\Services\SubscriptionSignupService;
use App\Enums\PaymentState;
use App\Enums\SubscriptionRenewalStatus;
use App\Enums\SubscriptionStatus;
use App\Models\InventoryItem;
use App\Models\PaymentGateway;
use App\Models\PaymentToken;
use App\Models\ProductVariant;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;

uses(RefreshDatabase::class);

function signupFixtures(array $planOverrides = []): array
{
    $user = User::factory()->create();
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $token = PaymentToken::factory()->create(['user_id' => $user->id, 'payment_gateway_id' => $gateway->id]);
    $plan = SubscriptionPlan::factory()->create($planOverrides);
    $variant = ProductVariant::factory()->create(['price_paise' => $plan->price_paise->paise()]);
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);

    return compact('user', 'gateway', 'token', 'plan', 'variant');
}

test('signing up while the feature flag is off throws', function () {
    ['user' => $user, 'token' => $token, 'plan' => $plan, 'variant' => $variant] = signupFixtures();

    expect(fn () => app(SubscriptionSignupService::class)->subscribe($user, $plan, $variant, $token))
        ->toThrow(SubscriptionsDisabledException::class);
});

test('a trial plan signs up as trialing with no immediate charge', function () {
    Feature::activate('subscriptions');
    ['user' => $user, 'token' => $token, 'plan' => $plan, 'variant' => $variant] = signupFixtures(['trial_days' => 14]);

    $subscription = app(SubscriptionSignupService::class)->subscribe($user, $plan, $variant, $token);

    expect($subscription->status)->toBe(SubscriptionStatus::Trialing)
        ->and($subscription->renewals)->toHaveCount(1)
        ->and($subscription->renewals->first()->status)->toBe(SubscriptionRenewalStatus::Scheduled)
        ->and($subscription->renewals->first()->payment_id)->toBeNull()
        ->and($subscription->items)->toHaveCount(1);
});

test('a no-trial plan signs up as active and is charged immediately', function () {
    Feature::activate('subscriptions');
    ['user' => $user, 'token' => $token, 'plan' => $plan, 'variant' => $variant] = signupFixtures(['trial_days' => 0]);

    $subscription = app(SubscriptionSignupService::class)->subscribe($user, $plan, $variant, $token);

    expect($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->renewals->first()->status)->toBe(SubscriptionRenewalStatus::Processing)
        ->and($subscription->renewals->first()->payment)->not->toBeNull()
        ->and($subscription->renewals->first()->payment->state)->toBe(PaymentState::Processing);
});
