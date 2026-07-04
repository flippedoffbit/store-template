<?php

use App\Enums\PaymentCallbackProcessStatus;
use App\Enums\PaymentState;
use App\Models\Payment;
use App\Models\PaymentCallback;
use App\Models\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('posting a signed fake-gateway webhook processes it end-to-end', function () {
    $gateway = PaymentGateway::factory()->create(['code' => 'fake', 'driver' => 'fake']);
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'processing', 'gateway_payment_id' => 'fake_pay_web_1']);

    $body = json_encode(['gateway_payment_id' => 'fake_pay_web_1', 'status' => 'paid']);
    $signature = hash_hmac('sha256', $body, 'fake-gateway-secret');

    $server = $this->transformHeadersToServerVars(['X-Fake-Signature' => $signature, 'Content-Type' => 'application/json']);
    $response = $this->call('POST', "/webhooks/gateways/{$gateway->code}", [], [], [], $server, $body);

    $response->assertNoContent();
    expect($payment->fresh()->state)->toBe(PaymentState::Paid)
        ->and(PaymentCallback::where('payment_gateway_id', $gateway->id)->first()->process_status)
        ->toBe(PaymentCallbackProcessStatus::Processed);
});

test('an unknown gateway code 404s', function () {
    $response = $this->call('POST', '/webhooks/gateways/does-not-exist', [], [], [], [], '{}');

    $response->assertNotFound();
});
