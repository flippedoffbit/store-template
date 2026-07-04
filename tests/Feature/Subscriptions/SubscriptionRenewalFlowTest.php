<?php

use App\Domain\Payments\Callbacks\PaymentCallbackIngestor;
use App\Domain\Payments\Drivers\FakeGatewayDriver;
use App\Domain\Subscriptions\Services\SubscriptionSignupService;
use App\Enums\OrderStatus;
use App\Enums\PaymentCallbackDirection;
use App\Enums\SubscriptionRenewalStatus;
use App\Enums\SubscriptionStatus;
use App\Models\InventoryItem;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\PaymentToken;
use App\Models\ProductVariant;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRenewal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;

uses(RefreshDatabase::class);

function subscribeWithTrial(int $trialDays = 14): array
{
    Feature::activate('subscriptions');
    $user = User::factory()->create();
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $token = PaymentToken::factory()->create(['user_id' => $user->id, 'payment_gateway_id' => $gateway->id]);
    $plan = SubscriptionPlan::factory()->create(['trial_days' => $trialDays, 'price_paise' => 50000]);
    $variant = ProductVariant::factory()->create(['price_paise' => 50000]);
    InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);

    $subscription = app(SubscriptionSignupService::class)->subscribe($user, $plan, $variant, $token);

    return compact('user', 'gateway', 'token', 'plan', 'variant', 'subscription');
}

function deliverRenewalWebhook(PaymentGateway $gateway, Payment $payment, string $scenario): void
{
    $payload = (new FakeGatewayDriver($gateway))->simulateWebhookPayload($payment, $scenario);
    app(PaymentCallbackIngestor::class)->ingest(
        $gateway,
        PaymentCallbackDirection::Webhook,
        $payload['headers'],
        $payload['body'],
        $payload['signature'],
        '127.0.0.1'
    );
}

test('trial signup -> trial-end renewal -> paid webhook advances the subscription and schedules the next cycle', function () {
    ['gateway' => $gateway, 'subscription' => $subscription] = subscribeWithTrial(14);

    // Nothing charged yet during the trial.
    expect($subscription->renewals->first()->status)->toBe(SubscriptionRenewalStatus::Scheduled);

    // Fast-forward to trial end and let the cron pick up the due renewal.
    SubscriptionRenewal::where('subscription_id', $subscription->id)->update(['scheduled_for' => now()->subMinute()]);
    $this->artisan('subscriptions:process-renewals');

    $renewal = SubscriptionRenewal::where('subscription_id', $subscription->id)->first();
    expect($renewal->status)->toBe(SubscriptionRenewalStatus::Processing);

    deliverRenewalWebhook($gateway, $renewal->payment, 'success');

    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->cycles_completed)->toBe(1)
        ->and($renewal->fresh()->status)->toBe(SubscriptionRenewalStatus::Paid)
        ->and($renewal->fresh()->order->status)->toBe(OrderStatus::Paid)
        ->and(SubscriptionRenewal::where('subscription_id', $subscription->id)->where('status', 'scheduled')->exists())->toBeTrue();
});

test('three consecutive failed renewal webhooks exhaust dunning and cancel the subscription', function () {
    ['gateway' => $gateway, 'subscription' => $subscription] = subscribeWithTrial(0);

    $renewal = SubscriptionRenewal::where('subscription_id', $subscription->id)->first();
    deliverRenewalWebhook($gateway, $renewal->fresh()->payment, 'failure');
    expect($subscription->fresh()->status)->toBe(SubscriptionStatus::PastDue);

    SubscriptionRenewal::whereKey($renewal->id)->update(['scheduled_for' => now()->subMinute()]);
    $this->artisan('subscriptions:process-renewals');
    deliverRenewalWebhook($gateway, $renewal->fresh()->payment, 'failure');
    expect($renewal->fresh()->attempt)->toBe(3);

    SubscriptionRenewal::whereKey($renewal->id)->update(['scheduled_for' => now()->subMinute()]);
    $this->artisan('subscriptions:process-renewals');
    deliverRenewalWebhook($gateway, $renewal->fresh()->payment, 'failure');

    expect($renewal->fresh()->status)->toBe(SubscriptionRenewalStatus::Failed)
        ->and($subscription->fresh()->status)->toBe(SubscriptionStatus::Cancelled);
});
