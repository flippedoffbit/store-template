<?php

use App\Domain\Payments\Services\RefundService;
use App\Enums\StockNotificationStatus;
use App\Mail\BackInStockMail;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\ProductVariant;
use App\Models\StockNotification;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('a refund restock notifies pending waitlist subscribers', function () {
    Mail::fake();

    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 0, 'reserved' => 0]);
    $subscription = StockNotification::factory()->create(['product_variant_id' => $variant->id, 'status' => StockNotificationStatus::Pending]);
    $cancelled = StockNotification::factory()->create(['product_variant_id' => $variant->id, 'status' => StockNotificationStatus::Cancelled]);

    $order = Order::factory()->create(['paid_total_paise' => 5000]);
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'fake_pay_1']);
    $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id]);

    app(RefundService::class)->request($payment, Money::ofPaise(5000), 'damaged item', lineItems: [
        ['order_item_id' => $orderItem->id, 'quantity' => 1, 'amount_paise' => Money::ofPaise(5000), 'restock' => true],
    ]);

    Mail::assertSent(BackInStockMail::class, fn ($mail) => $mail->subscription->is($subscription));
    expect($subscription->fresh()->status)->toBe(StockNotificationStatus::Notified)
        ->and($cancelled->fresh()->status)->toBe(StockNotificationStatus::Cancelled);
});

test('restocking to still-zero available does not notify', function () {
    Mail::fake();

    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 0, 'reserved' => 5]);
    StockNotification::factory()->create(['product_variant_id' => $variant->id, 'status' => StockNotificationStatus::Pending]);

    $order = Order::factory()->create(['paid_total_paise' => 5000]);
    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id, 'gateway_payment_id' => 'fake_pay_1']);
    $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'product_variant_id' => $variant->id]);

    // Restocks 1 unit but 5 are still reserved, so available() stays <= 0.
    // The refund itself still completes normally (RefundProcessedMail is
    // expected) — only the back-in-stock notification should be absent.
    app(RefundService::class)->request($payment, Money::ofPaise(5000), 'damaged item', lineItems: [
        ['order_item_id' => $orderItem->id, 'quantity' => 1, 'amount_paise' => Money::ofPaise(5000), 'restock' => true],
    ]);

    Mail::assertNotSent(BackInStockMail::class);
});
