<?php

use App\Domain\Payments\Drivers\RazorpayGatewayDriver;
use App\Domain\Payments\Exceptions\MalformedWebhookException;
use App\Enums\PaymentVerificationStatus;
use App\Enums\RefundVerificationStatus;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Refund;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function razorpayGateway(): PaymentGateway
{
    return PaymentGateway::factory()->create([
        'driver' => 'razorpay',
        'credentials' => ['key_id' => 'rzp_test_key', 'key_secret' => 'rzp_test_secret', 'webhook_secret' => 'whsec_test'],
    ]);
}

test('initiate creates a Razorpay order and returns a redirect URL', function () {
    Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'order_ABC123'], 200)]);

    $gateway = razorpayGateway();
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'amount_paise' => 50000, 'currency' => 'INR']);

    $result = (new RazorpayGatewayDriver($gateway))->initiate($payment);

    expect($result->gatewayOrderId)->toBe('order_ABC123')
        ->and($result->redirectUrl)->toContain('order_ABC123');

    Http::assertSent(fn ($request) => $request->url() === 'https://api.razorpay.com/v1/orders'
        && $request['amount'] === 50000
        && $request['currency'] === 'INR');
});

test('verify maps Razorpay payment statuses onto PaymentVerificationStatus', function () {
    Http::fake(['api.razorpay.com/*' => Http::response(['status' => 'captured'], 200)]);

    $gateway = razorpayGateway();
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'pay_XYZ']);

    expect((new RazorpayGatewayDriver($gateway))->verify($payment)->status)->toBe(PaymentVerificationStatus::Paid);
});

test('refund posts to the refund endpoint and maps the result', function () {
    Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'rfnd_1', 'status' => 'processed'], 200)]);

    $gateway = razorpayGateway();
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'pay_XYZ']);
    $refund = Refund::factory()->create(['payment_id' => $payment->id, 'amount_paise' => 10000]);

    $result = (new RazorpayGatewayDriver($gateway))->refund($refund);

    expect($result->status)->toBe(RefundVerificationStatus::Completed)
        ->and($result->gatewayRefundId)->toBe('rfnd_1');
});

test('verifySignature validates the HMAC and rejects a forged one', function () {
    $driver = new RazorpayGatewayDriver(razorpayGateway());
    $body = '{"event":"payment.captured"}';
    $validSignature = hash_hmac('sha256', $body, 'whsec_test');

    expect($driver->verifySignature($body, ['x-razorpay-signature' => [$validSignature]]))->toBeTrue()
        ->and($driver->verifySignature($body, ['x-razorpay-signature' => ['forged']]))->toBeFalse();
});

test('parseWebhook extracts the payment entity from Razorpay\'s real payload shape', function () {
    $driver = new RazorpayGatewayDriver(razorpayGateway());
    $body = json_encode([
        'event' => 'payment.captured',
        'payload' => ['payment' => ['entity' => ['id' => 'pay_XYZ', 'order_id' => 'order_ABC', 'status' => 'captured']]],
    ]);

    $event = $driver->parseWebhook($body, []);

    expect($event->gatewayPaymentId)->toBe('pay_XYZ')
        ->and($event->gatewayOrderId)->toBe('order_ABC')
        ->and($event->status)->toBe(PaymentVerificationStatus::Paid);
});

test('parseWebhook throws on an unrecognized payload shape', function () {
    $driver = new RazorpayGatewayDriver(razorpayGateway());

    expect(fn () => $driver->parseWebhook('{"unexpected":"shape"}', []))
        ->toThrow(MalformedWebhookException::class);
});
