<?php

use App\Domain\Subscriptions\Services\SubscriptionRenewalService;
use App\Enums\PaymentState;
use App\Enums\SubscriptionRenewalStatus;
use App\Enums\SubscriptionStatus;
use App\Models\InventoryItem;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\PaymentToken;
use App\Models\ProductVariant;
use App\Models\Subscription;
use App\Models\SubscriptionItem;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRenewal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function renewalService(): SubscriptionRenewalService
{
    return app(SubscriptionRenewalService::class);
}

function subscriptionWithToken(array $planOverrides = []): Subscription
{
    $user = User::factory()->create();
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $token = PaymentToken::factory()->create(['user_id' => $user->id, 'payment_gateway_id' => $gateway->id]);
    $plan = SubscriptionPlan::factory()->create($planOverrides);
    $subscription = Subscription::factory()->create([
        'user_id' => $user->id,
        'subscription_plan_id' => $plan->id,
        'payment_token_id' => $token->id,
        'status' => 'active',
        'cycles_completed' => 0,
    ]);
    $variant = ProductVariant::factory()->create(['price_paise' => $plan->price_paise->paise()]);
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);
    SubscriptionItem::factory()->create(['subscription_id' => $subscription->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => $plan->price_paise]);

    return $subscription->fresh();
}

test('executeRenewal creates an order, charges it, and moves the payment to processing', function () {
    $subscription = subscriptionWithToken();
    $renewal = SubscriptionRenewal::factory()->create(['subscription_id' => $subscription->id]);

    renewalService()->executeRenewal($renewal->fresh());

    $renewal->refresh();
    expect($renewal->status)->toBe(SubscriptionRenewalStatus::Processing)
        ->and($renewal->order_id)->not->toBeNull()
        ->and($renewal->payment_id)->not->toBeNull()
        ->and($renewal->payment->state)->toBe(PaymentState::Processing)
        ->and($renewal->order->is_editable)->toBeFalse();
});

test('executeRenewal adds the signup fee on the very first cycle', function () {
    $subscription = subscriptionWithToken(['signup_fee_paise' => 5000, 'price_paise' => 100000]);
    $renewal = SubscriptionRenewal::factory()->create(['subscription_id' => $subscription->id]);

    renewalService()->executeRenewal($renewal->fresh());

    expect($renewal->fresh()->order->grand_total_paise->paise())->toBe(105000);
});

test('handlePaymentResolved on a paid renewal advances the period, activates, and schedules the next cycle', function () {
    $subscription = subscriptionWithToken();
    $subscription->update(['status' => 'trialing']);
    $renewal = SubscriptionRenewal::factory()->create(['subscription_id' => $subscription->id]);
    renewalService()->executeRenewal($renewal->fresh());
    $payment = $renewal->fresh()->payment;

    renewalService()->handlePaymentResolved($payment, PaymentState::Paid);

    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->cycles_completed)->toBe(1)
        ->and(SubscriptionRenewal::where('subscription_id', $subscription->id)->where('status', 'scheduled')->exists())->toBeTrue();
});

test('handlePaymentResolved on a failed renewal retries with backoff before cancelling', function () {
    $subscription = subscriptionWithToken();
    $renewal = SubscriptionRenewal::factory()->create(['subscription_id' => $subscription->id]);
    renewalService()->executeRenewal($renewal->fresh());
    $payment = $renewal->fresh()->payment;

    renewalService()->handlePaymentResolved($payment, PaymentState::Failed);

    $renewal->refresh();
    expect($renewal->status)->toBe(SubscriptionRenewalStatus::Retrying)
        ->and($renewal->attempt)->toBe(2)
        ->and($subscription->fresh()->status)->toBe(SubscriptionStatus::PastDue);

    // second attempt
    renewalService()->executeRenewal($renewal->fresh());
    renewalService()->handlePaymentResolved($renewal->fresh()->payment, PaymentState::Failed);

    $renewal->refresh();
    expect($renewal->status)->toBe(SubscriptionRenewalStatus::Retrying)
        ->and($renewal->attempt)->toBe(3);

    // third (final) attempt exhausts retries
    renewalService()->executeRenewal($renewal->fresh());
    renewalService()->handlePaymentResolved($renewal->fresh()->payment, PaymentState::Failed);

    expect($renewal->fresh()->status)->toBe(SubscriptionRenewalStatus::Failed)
        ->and($subscription->fresh()->status)->toBe(SubscriptionStatus::Cancelled);
});

test('handlePaymentResolved ignores payments that are not tied to a renewal', function () {
    $subscription = subscriptionWithToken();
    $payment = Payment::factory()->create();

    renewalService()->handlePaymentResolved($payment, PaymentState::Paid);

    expect(true)->toBeTrue();
});
