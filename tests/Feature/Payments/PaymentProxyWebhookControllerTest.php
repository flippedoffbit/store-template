<?php

use App\Domain\Payments\Proxy\IdentityProxyTransformer;
use App\Enums\PaymentState;
use App\Models\Payment;
use App\Models\PaymentCallback;
use App\Models\PaymentGateway;
use App\Models\PaymentProxy;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a validly-signed proxy payload is transformed and ingested', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'processing', 'gateway_payment_id' => 'fake_pay_proxy_1']);
    $proxy = PaymentProxy::factory()->create([
        'gateway_id' => $gateway->id,
        'transformer_class' => IdentityProxyTransformer::class,
        'shared_secret' => 'proxy-secret',
        'hmac_algo' => 'sha256',
        'hmac_header' => 'x-proxy-signature',
    ]);

    $body = json_encode(['gateway_payment_id' => 'fake_pay_proxy_1', 'status' => 'paid']);
    $signature = hash_hmac('sha256', $body, 'proxy-secret');

    $server = $this->transformHeadersToServerVars(['X-Proxy-Signature' => $signature, 'Content-Type' => 'application/json']);
    $response = $this->call('POST', "/webhooks/proxies/{$proxy->code}", [], [], [], $server, $body);

    $response->assertNoContent();
    expect($payment->fresh()->state)->toBe(PaymentState::Paid);
});

test('an invalid HMAC is rejected with 401 and no callback is created', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $proxy = PaymentProxy::factory()->create([
        'gateway_id' => $gateway->id,
        'shared_secret' => 'proxy-secret',
        'hmac_header' => 'x-proxy-signature',
    ]);

    $body = json_encode(['gateway_payment_id' => 'whatever', 'status' => 'paid']);

    $server = $this->transformHeadersToServerVars(['X-Proxy-Signature' => 'forged', 'Content-Type' => 'application/json']);
    $response = $this->call('POST', "/webhooks/proxies/{$proxy->code}", [], [], [], $server, $body);

    $response->assertStatus(401);
    expect(PaymentCallback::count())->toBe(0);
});

test('an inactive proxy is rejected even with a valid HMAC', function () {
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $proxy = PaymentProxy::factory()->create([
        'gateway_id' => $gateway->id,
        'shared_secret' => 'proxy-secret',
        'hmac_header' => 'x-proxy-signature',
        'is_active' => false,
    ]);

    $body = json_encode(['gateway_payment_id' => 'whatever', 'status' => 'paid']);
    $signature = hash_hmac('sha256', $body, 'proxy-secret');

    $server = $this->transformHeadersToServerVars(['X-Proxy-Signature' => $signature, 'Content-Type' => 'application/json']);
    $response = $this->call('POST', "/webhooks/proxies/{$proxy->code}", [], [], [], $server, $body);

    $response->assertStatus(401);
});
