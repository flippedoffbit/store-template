<?php

use App\Domain\Payments\Services\RefundService;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a completed refund with restock=true returns the line quantity to on_hand', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 5, 'reserved' => 0]);
    $order = Order::factory()->create(['paid_total_paise' => 29900]);
    $item = OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'fake_pay_1']);

    app(RefundService::class)->request($payment, Money::ofPaise(29900), 'damaged item', lineItems: [
        ['order_item_id' => $item->id, 'quantity' => 1, 'amount_paise' => Money::ofPaise(29900), 'restock' => true],
    ]);

    expect($inventory->fresh()->on_hand)->toBe(6);
});

test('a completed refund with restock=false leaves stock untouched', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 5, 'reserved' => 0]);
    $order = Order::factory()->create(['paid_total_paise' => 29900]);
    $item = OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'fake_pay_1']);

    app(RefundService::class)->request($payment, Money::ofPaise(29900), 'goodwill credit', lineItems: [
        ['order_item_id' => $item->id, 'quantity' => 1, 'amount_paise' => Money::ofPaise(29900), 'restock' => false],
    ]);

    expect($inventory->fresh()->on_hand)->toBe(5);
});

test('a failed refund never restocks', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 5, 'reserved' => 0]);
    $order = Order::factory()->create(['paid_total_paise' => 29900]);
    $item = OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'fake_pay_1']);

    app(RefundService::class)->request($payment, Money::ofPaise(29900), 'damaged item', meta: ['fake_scenario' => 'failure'], lineItems: [
        ['order_item_id' => $item->id, 'quantity' => 1, 'amount_paise' => Money::ofPaise(29900), 'restock' => true],
    ]);

    expect($inventory->fresh()->on_hand)->toBe(5);
});
