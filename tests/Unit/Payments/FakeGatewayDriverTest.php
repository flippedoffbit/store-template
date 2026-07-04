<?php

use App\Domain\Payments\Drivers\FakeGatewayDriver;
use App\Domain\Payments\Exceptions\MalformedWebhookException;
use App\Enums\PaymentVerificationStatus;
use App\Models\Payment;
use App\Models\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function fakeDriver(): FakeGatewayDriver
{
    return new FakeGatewayDriver(PaymentGateway::factory()->make());
}

test('success scenario verifies as paid', function () {
    $payment = Payment::factory()->make(['meta' => ['fake_scenario' => 'success']]);

    expect(fakeDriver()->verify($payment)->status)->toBe(PaymentVerificationStatus::Paid);
});

test('failure scenario verifies as failed with a reason', function () {
    $payment = Payment::factory()->make(['meta' => ['fake_scenario' => 'failure']]);

    $result = fakeDriver()->verify($payment);

    expect($result->status)->toBe(PaymentVerificationStatus::Failed)
        ->and($result->failureReason)->not->toBeNull();
});

test('delayed scenario is pending until a second verify attempt', function () {
    $payment = Payment::factory()->make(['meta' => ['fake_scenario' => 'delayed'], 'verify_attempts' => 0]);
    expect(fakeDriver()->verify($payment)->status)->toBe(PaymentVerificationStatus::Pending);

    $payment->verify_attempts = 1;
    expect(fakeDriver()->verify($payment)->status)->toBe(PaymentVerificationStatus::Paid);
});

test('never_arrives scenario is always pending', function () {
    $payment = Payment::factory()->make(['meta' => ['fake_scenario' => 'never_arrives'], 'verify_attempts' => 10]);

    expect(fakeDriver()->verify($payment)->status)->toBe(PaymentVerificationStatus::Pending);
});

test('simulateWebhookPayload produces a validly signed payload the driver accepts', function () {
    $payment = Payment::factory()->make(['gateway_payment_id' => 'fake_pay_123']);
    $driver = fakeDriver();

    $payload = $driver->simulateWebhookPayload($payment, 'success');

    expect($driver->verifySignature($payload['body'], $payload['headers']))->toBeTrue();

    $event = $driver->parseWebhook($payload['body'], $payload['headers']);

    expect($event->gatewayPaymentId)->toBe('fake_pay_123')
        ->and($event->status)->toBe(PaymentVerificationStatus::Paid);
});

test('malformed payloads throw when parsed, even though correctly signed', function () {
    $payment = Payment::factory()->make(['gateway_payment_id' => 'fake_pay_123']);
    $driver = fakeDriver();

    $payload = $driver->simulateWebhookPayload($payment, 'malformed');

    expect($driver->verifySignature($payload['body'], $payload['headers']))->toBeTrue();

    expect(fn () => $driver->parseWebhook($payload['body'], $payload['headers']))
        ->toThrow(MalformedWebhookException::class);
});

test('a forged signature is rejected', function () {
    $driver = fakeDriver();

    expect($driver->verifySignature('{"gateway_payment_id":"x","status":"paid"}', ['x-fake-signature' => ['forged']]))
        ->toBeFalse();
});
