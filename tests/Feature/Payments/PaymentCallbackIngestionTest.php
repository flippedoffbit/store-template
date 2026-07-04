<?php

use App\Domain\Payments\Callbacks\PaymentCallbackIngestor;
use App\Domain\Payments\Drivers\FakeGatewayDriver;
use App\Enums\PaymentCallbackDirection;
use App\Enums\PaymentCallbackProcessStatus;
use App\Enums\PaymentState;
use App\Models\Payment;
use App\Models\PaymentCallback;
use App\Models\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function ingestor(): PaymentCallbackIngestor
{
    return app(PaymentCallbackIngestor::class);
}

test('a successful webhook transitions the payment to paid', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'processing', 'gateway_payment_id' => 'fake_pay_1']);
    $payload = (new FakeGatewayDriver($gateway))->simulateWebhookPayload($payment, 'success');

    $callback = ingestor()->ingest($gateway, PaymentCallbackDirection::Webhook, $payload['headers'], $payload['body'], $payload['signature'], '127.0.0.1');

    expect($callback->fresh()->process_status)->toBe(PaymentCallbackProcessStatus::Processed)
        ->and($payment->fresh()->state)->toBe(PaymentState::Paid);
});

test('a failure webhook transitions the payment to failed', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'processing', 'gateway_payment_id' => 'fake_pay_2']);
    $payload = (new FakeGatewayDriver($gateway))->simulateWebhookPayload($payment, 'failure');

    ingestor()->ingest($gateway, PaymentCallbackDirection::Webhook, $payload['headers'], $payload['body'], $payload['signature'], '127.0.0.1');

    expect($payment->fresh()->state)->toBe(PaymentState::Failed);
});

test('a duplicate delivery is stored for audit but not reprocessed', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'processing', 'gateway_payment_id' => 'fake_pay_3']);
    $payload = (new FakeGatewayDriver($gateway))->simulateWebhookPayload($payment, 'success');

    $first = ingestor()->ingest($gateway, PaymentCallbackDirection::Webhook, $payload['headers'], $payload['body'], $payload['signature'], '127.0.0.1');
    $second = ingestor()->ingest($gateway, PaymentCallbackDirection::Webhook, $payload['headers'], $payload['body'], $payload['signature'], '127.0.0.1');

    expect($second->process_status)->toBe(PaymentCallbackProcessStatus::Duplicate)
        ->and($second->replay_of_id)->toBe($first->id)
        ->and(PaymentCallback::count())->toBe(2)
        ->and($payment->fresh()->state)->toBe(PaymentState::Paid);
});

test('a malformed payload is marked failed and never touches the payment', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'processing', 'gateway_payment_id' => 'fake_pay_4']);
    $payload = (new FakeGatewayDriver($gateway))->simulateWebhookPayload($payment, 'malformed');

    $callback = ingestor()->ingest($gateway, PaymentCallbackDirection::Webhook, $payload['headers'], $payload['body'], $payload['signature'], '127.0.0.1');

    expect($callback->fresh()->process_status)->toBe(PaymentCallbackProcessStatus::Failed)
        ->and($payment->fresh()->state)->toBe(PaymentState::Processing);
});

test('an invalid signature is rejected without processing', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'processing', 'gateway_payment_id' => 'fake_pay_5']);

    $callback = ingestor()->ingest(
        $gateway,
        PaymentCallbackDirection::Webhook,
        ['x-fake-signature' => ['forged']],
        '{"gateway_payment_id":"fake_pay_5","status":"paid"}',
        'forged',
        '127.0.0.1'
    );

    expect($callback->fresh()->process_status)->toBe(PaymentCallbackProcessStatus::Failed)
        ->and($payment->fresh()->state)->toBe(PaymentState::Processing);
});

test('a redirect-direction callback ignores the parsed status and re-verifies server-to-server', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    // verify() would say Failed (fake_scenario), even though the webhook payload below claims "paid".
    $payment = Payment::factory()->create([
        'payment_gateway_id' => $gateway->id,
        'state' => 'processing',
        'gateway_payment_id' => 'fake_pay_6',
        'meta' => ['fake_scenario' => 'failure'],
    ]);
    $payload = (new FakeGatewayDriver($gateway))->simulateWebhookPayload($payment, 'success');

    ingestor()->ingest($gateway, PaymentCallbackDirection::Redirect, $payload['headers'], $payload['body'], $payload['signature'], '127.0.0.1');

    expect($payment->fresh()->state)->toBe(PaymentState::Failed);
});

test('a callback with no matching payment is ignored', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $body = json_encode(['gateway_payment_id' => 'unmatched_pay_id', 'status' => 'paid']);
    $signature = hash_hmac('sha256', $body, 'fake-gateway-secret');

    $callback = ingestor()->ingest($gateway, PaymentCallbackDirection::Webhook, ['x-fake-signature' => [$signature]], $body, $signature, '127.0.0.1');

    expect($callback->fresh()->process_status)->toBe(PaymentCallbackProcessStatus::Ignored);
});
