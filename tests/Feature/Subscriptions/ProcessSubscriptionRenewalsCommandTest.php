<?php

use App\Enums\SubscriptionRenewalStatus;
use App\Enums\SubscriptionStatus;
use App\Models\InventoryItem;
use App\Models\PaymentGateway;
use App\Models\PaymentToken;
use App\Models\ProductVariant;
use App\Models\Subscription;
use App\Models\SubscriptionItem;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRenewal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;

uses(RefreshDatabase::class);

function dueSubscription(array $overrides = []): Subscription
{
    $user = User::factory()->create();
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $token = PaymentToken::factory()->create(['user_id' => $user->id, 'payment_gateway_id' => $gateway->id]);
    $plan = SubscriptionPlan::factory()->create();
    $subscription = Subscription::factory()->create(array_merge([
        'user_id' => $user->id,
        'subscription_plan_id' => $plan->id,
        'payment_token_id' => $token->id,
        'status' => 'trialing',
    ], $overrides));
    $variant = ProductVariant::factory()->create(['price_paise' => $plan->price_paise->paise()]);
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);
    SubscriptionItem::factory()->create(['subscription_id' => $subscription->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => $plan->price_paise]);

    return $subscription->fresh();
}

test('the gate off, the command no-ops', function () {
    $subscription = dueSubscription();
    SubscriptionRenewal::factory()->create(['subscription_id' => $subscription->id, 'status' => 'scheduled', 'scheduled_for' => now()->subMinute()]);

    $this->artisan('subscriptions:process-renewals')->assertExitCode(0);

    expect(SubscriptionRenewal::first()->status)->toBe(SubscriptionRenewalStatus::Scheduled);
});

test('a due renewal is charged', function () {
    Feature::activate('subscriptions');
    $subscription = dueSubscription();
    $renewal = SubscriptionRenewal::factory()->create(['subscription_id' => $subscription->id, 'status' => 'scheduled', 'scheduled_for' => now()->subMinute()]);

    $this->artisan('subscriptions:process-renewals')->assertExitCode(0);

    expect($renewal->fresh()->status)->toBe(SubscriptionRenewalStatus::Processing);
});

test('a not-yet-due renewal is left alone', function () {
    Feature::activate('subscriptions');
    $subscription = dueSubscription();
    $renewal = SubscriptionRenewal::factory()->create(['subscription_id' => $subscription->id, 'status' => 'scheduled', 'scheduled_for' => now()->addDay()]);

    $this->artisan('subscriptions:process-renewals');

    expect($renewal->fresh()->status)->toBe(SubscriptionRenewalStatus::Scheduled);
});

test('a due renewal on a cancel_at_period_end subscription finalizes cancellation instead of charging', function () {
    Feature::activate('subscriptions');
    $subscription = dueSubscription(['status' => 'active', 'cancel_at_period_end' => true]);
    $renewal = SubscriptionRenewal::factory()->create(['subscription_id' => $subscription->id, 'status' => 'scheduled', 'scheduled_for' => now()->subMinute()]);

    $this->artisan('subscriptions:process-renewals');

    expect($subscription->fresh()->status)->toBe(SubscriptionStatus::Cancelled)
        ->and(SubscriptionRenewal::find($renewal->id))->toBeNull();
});
