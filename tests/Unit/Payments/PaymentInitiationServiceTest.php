<?php

use App\Domain\Payments\Services\PaymentInitiationService;
use App\Enums\PaymentState;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('initiate creates a payment, calls the driver, and transitions to initiated', function () {
    $order = Order::factory()->create(['currency' => 'INR']);
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);

    $payment = app(PaymentInitiationService::class)->initiate($order, $gateway, Money::ofPaise(150000));

    expect($payment->state)->toBe(PaymentState::Initiated)
        ->and($payment->order_id)->toBe($order->id)
        ->and($payment->amount_paise->paise())->toBe(150000)
        ->and($payment->gateway_payment_id)->not->toBeNull()
        ->and($payment->attempt_number)->toBe(1)
        ->and($payment->initiated_at)->not->toBeNull();
});

test('attempt_number increments across multiple payments for the same order', function () {
    $order = Order::factory()->create();
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $service = app(PaymentInitiationService::class);

    $service->initiate($order, $gateway, Money::ofPaise(1000));
    $second = $service->initiate($order, $gateway, Money::ofPaise(1000));

    expect($second->attempt_number)->toBe(2);
});

test('a deposit/partial payment stores its deposit and partial flag', function () {
    $order = Order::factory()->create();
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);

    $payment = app(PaymentInitiationService::class)->initiate(
        $order,
        $gateway,
        Money::ofPaise(100000),
        null,
        true,
        Money::ofPaise(25000)
    );

    expect($payment->is_partial)->toBeTrue()
        ->and($payment->deposit_paise->paise())->toBe(25000);
});
