<?php

use App\Domain\Payments\Services\RefundService;
use App\Enums\RefundState;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a synchronous gateway refund completes immediately and updates the order total', function () {
    $order = Order::factory()->create(['refunded_total_paise' => 0]);
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'fake_pay_1']);

    $refund = app(RefundService::class)->request($payment, Money::ofPaise(20000), 'customer request');

    expect($refund->state)->toBe(RefundState::Completed)
        ->and($order->fresh()->refunded_total_paise->paise())->toBe(20000);
});

test('a failing gateway refund does not touch the order refunded total', function () {
    $order = Order::factory()->create(['refunded_total_paise' => 0]);
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'fake_pay_1']);

    $refund = app(RefundService::class)->request(
        $payment,
        Money::ofPaise(20000),
        'customer request',
        meta: ['fake_scenario' => 'failure']
    );

    expect($refund->state)->toBe(RefundState::Failed)
        ->and($order->fresh()->refunded_total_paise->paise())->toBe(0);
});

test('two partial refunds accumulate on the order via exact Money addition', function () {
    $order = Order::factory()->create(['refunded_total_paise' => 0]);
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'fake_pay_1']);
    $service = app(RefundService::class);

    $service->request($payment, Money::ofPaise(10000), 'first');
    $service->request($payment, Money::ofPaise(15000), 'second');

    expect($order->fresh()->refunded_total_paise->paise())->toBe(25000);
});

test('line-level refund items are recorded against the refund', function () {
    $order = Order::factory()->create();
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'fake_pay_1']);
    $orderItem = OrderItem::factory()->create(['order_id' => $order->id]);

    $refund = app(RefundService::class)->request($payment, Money::ofPaise(5000), 'damaged item', lineItems: [
        ['order_item_id' => $orderItem->id, 'quantity' => 1, 'amount_paise' => Money::ofPaise(5000), 'restock' => true],
    ]);

    expect($refund->refundItems)->toHaveCount(1)
        ->and($refund->refundItems->first()->amount_paise->paise())->toBe(5000)
        ->and($refund->refundItems->first()->restock)->toBeTrue();
});

test('a completed refund dispatches a refund-processed notification', function () {
    $order = Order::factory()->create();
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'fake_pay_1']);

    $refund = app(RefundService::class)->request($payment, Money::ofPaise(20000), 'customer request');

    $log = NotificationLog::where('notifiable_id', $order->id)->where('notifiable_type', Order::class)->where('type', 'refund_processed')->first();

    expect($log)->not->toBeNull()
        ->and($log->payload['refund_id'])->toBe($refund->id);
});

test('a failing refund does not dispatch a refund-processed notification', function () {
    $order = Order::factory()->create();
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'fake_pay_1']);

    app(RefundService::class)->request($payment, Money::ofPaise(20000), 'customer request', meta: ['fake_scenario' => 'failure']);

    expect(NotificationLog::where('notifiable_id', $order->id)->where('type', 'refund_processed')->exists())->toBeFalse();
});
