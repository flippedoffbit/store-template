<?php

use App\Domain\Subscriptions\Services\SubscriptionManagementService;
use App\Domain\Wallet\Services\WalletService;
use App\Enums\PaymentState;
use App\Enums\SubscriptionRenewalStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\WalletTransactionType;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\PaymentToken;
use App\Models\ProductVariant;
use App\Models\Subscription;
use App\Models\SubscriptionItem;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRenewal;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function managementService(): SubscriptionManagementService
{
    return app(SubscriptionManagementService::class);
}

function activeSubscriptionWithToken(array $planOverrides = []): Subscription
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
    ]);
    $variant = ProductVariant::factory()->create(['price_paise' => $plan->price_paise->paise()]);
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);
    SubscriptionItem::factory()->create(['subscription_id' => $subscription->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => $plan->price_paise]);

    return $subscription->fresh();
}

test('pause moves to paused and drops the pending scheduled renewal', function () {
    $subscription = activeSubscriptionWithToken();
    SubscriptionRenewal::factory()->create(['subscription_id' => $subscription->id, 'status' => 'scheduled']);

    $result = managementService()->pause($subscription);

    expect($result->status)->toBe(SubscriptionStatus::Paused)
        ->and(SubscriptionRenewal::where('subscription_id', $subscription->id)->count())->toBe(0);
});

test('resume reactivates and charges immediately for a fresh period', function () {
    $subscription = activeSubscriptionWithToken();
    managementService()->pause($subscription);

    $result = managementService()->resume($subscription->fresh());

    expect($result->status)->toBe(SubscriptionStatus::Active)
        ->and($result->paused_until)->toBeNull();

    $renewal = SubscriptionRenewal::where('subscription_id', $subscription->id)->latest('id')->first();
    expect($renewal->status)->toBe(SubscriptionRenewalStatus::Processing)
        ->and($renewal->payment->state)->toBe(PaymentState::Processing);
});

test('immediate cancel moves to cancelled and drops pending renewals', function () {
    $subscription = activeSubscriptionWithToken();
    SubscriptionRenewal::factory()->create(['subscription_id' => $subscription->id, 'status' => 'scheduled']);

    $result = managementService()->cancel($subscription, atPeriodEnd: false);

    expect($result->status)->toBe(SubscriptionStatus::Cancelled)
        ->and(SubscriptionRenewal::where('subscription_id', $subscription->id)->count())->toBe(0);
});

test('cancel at period end just flags the subscription without changing status', function () {
    $subscription = activeSubscriptionWithToken();

    $result = managementService()->cancel($subscription, atPeriodEnd: true);

    expect($result->status)->toBe(SubscriptionStatus::Active)
        ->and($result->cancel_at_period_end)->toBeTrue();
});

test('changePlan charges the prorated upgrade difference and swaps the plan', function () {
    $subscription = activeSubscriptionWithToken(['price_paise' => 100000]);
    $subscription->update([
        'current_period_start' => now()->subDays(15),
        'current_period_end' => now()->addDays(15),
    ]);
    $newPlan = SubscriptionPlan::factory()->create(['price_paise' => 200000]);

    $result = managementService()->changePlan($subscription->fresh(), $newPlan);

    expect($result->subscription_plan_id)->toBe($newPlan->id)
        ->and($result->items->first()->unit_price_paise->paise())->toBe(200000);

    // roughly half the period remains: (200000-100000) * ~50% = ~50000 charged as a fee-only order
    $order = Order::where('created_via', 'subscription')->latest('id')->first();
    expect($order->fee_total_paise->paise())->toBeGreaterThan(45000)
        ->and($order->fee_total_paise->paise())->toBeLessThan(55000)
        ->and($order->items)->toHaveCount(0);
});

test('changePlan on a downgrade returns the unused value as wallet store credit', function () {
    $subscription = activeSubscriptionWithToken(['price_paise' => 200000]);
    $subscription->update([
        'current_period_start' => now()->subDays(15),
        'current_period_end' => now()->addDays(15),
    ]);
    $cheaperPlan = SubscriptionPlan::factory()->create(['price_paise' => 100000]);

    $result = managementService()->changePlan($subscription->fresh(), $cheaperPlan);

    expect($result->subscription_plan_id)->toBe($cheaperPlan->id)
        ->and($result->items->first()->unit_price_paise->paise())->toBe(100000);

    // No proration order/charge on a downgrade...
    expect(Order::where('created_via', 'subscription')->count())->toBe(0);

    // ...instead ~half the period's (200000-100000) difference lands as store credit.
    $balance = app(WalletService::class)->balanceFor($subscription->user);
    expect($balance->paise())->toBeGreaterThan(45000)
        ->and($balance->paise())->toBeLessThan(55000);

    $credit = WalletTransaction::query()->where('source', 'subscription_downgrade')->first();
    expect($credit)->not->toBeNull()
        ->and($credit->type)->toBe(WalletTransactionType::Credit)
        ->and($credit->reference->is($subscription))->toBeTrue();
});

test('changePlan throws for a multi-item subscription', function () {
    $subscription = activeSubscriptionWithToken();
    $variant = ProductVariant::factory()->create();
    InventoryItem::factory()->create(['product_variant_id' => $variant->id]);
    SubscriptionItem::factory()->create(['subscription_id' => $subscription->id, 'product_variant_id' => $variant->id]);
    $newPlan = SubscriptionPlan::factory()->create();

    expect(fn () => managementService()->changePlan($subscription->fresh(), $newPlan))->toThrow(LogicException::class);
});
