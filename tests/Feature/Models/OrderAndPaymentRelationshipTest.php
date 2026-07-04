<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentState;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('order belongs to a user and has many items', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $user->id]);
    $items = OrderItem::factory(2)->create(['order_id' => $order->id]);

    expect($order->user->is($user))->toBeTrue()
        ->and($order->fresh()->items)->toHaveCount(2)
        ->and($items->first()->order->is($order))->toBeTrue();
});

test('order status casts to the OrderStatus backed enum', function () {
    $order = Order::factory()->create(['status' => 'paid']);

    expect($order->status)->toBe(OrderStatus::Paid);
});

test('an order is paid once any of its payment attempts reaches paid', function () {
    $order = Order::factory()->create();
    $gateway = PaymentGateway::factory()->create();

    Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'state' => 'failed']);
    expect($order->isPaid())->toBeFalse();

    Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'state' => 'paid']);
    expect($order->isPaid())->toBeTrue();
});

test('payment state casts to the PaymentState backed enum and belongs to order + gateway', function () {
    $order = Order::factory()->create();
    $gateway = PaymentGateway::factory()->create();
    $payment = Payment::factory()->create([
        'order_id' => $order->id,
        'payment_gateway_id' => $gateway->id,
        'state' => 'verifying',
    ]);

    expect($payment->state)->toBe(PaymentState::Verifying)
        ->and($payment->order->is($order))->toBeTrue()
        ->and($payment->paymentGateway->is($gateway))->toBeTrue();
});

test('refund belongs to a payment and an order', function () {
    $order = Order::factory()->create();
    $gateway = PaymentGateway::factory()->create();
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'state' => 'paid']);

    $refund = Refund::create([
        'payment_id' => $payment->id,
        'order_id' => $order->id,
        'amount_paise' => 10000,
        'state' => 'requested',
        'idempotency_key' => (string) Str::ulid(),
    ]);

    expect($refund->payment->is($payment))->toBeTrue()
        ->and($refund->order->is($order))->toBeTrue()
        ->and($payment->fresh()->refunds->first()->is($refund))->toBeTrue();
});
