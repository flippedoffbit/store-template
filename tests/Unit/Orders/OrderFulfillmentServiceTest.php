<?php

use App\Domain\Orders\Services\OrderFulfillmentService;
use App\Enums\OrderStatus;
use App\Jobs\GenerateOrderInvoiceJob;
use App\Models\DownloadableFile;
use App\Models\DownloadPermission;
use App\Models\InventoryItem;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\StockReservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

function fulfillmentService(): OrderFulfillmentService
{
    return app(OrderFulfillmentService::class);
}

test('a paid payment marks the order paid, commits stock, and grants downloads', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 3]);
    $order = Order::factory()->create(['status' => 'awaiting_payment', 'paid_total_paise' => 0]);
    $item = OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $variant->product_id, 'product_variant_id' => $variant->id, 'quantity' => 3]);
    StockReservation::factory()->create(['inventory_item_id' => $inventory->id, 'order_id' => $order->id, 'quantity' => 3, 'status' => 'active']);
    DownloadableFile::factory()->create(['product_id' => $variant->product_id]);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'amount_paise' => 150000]);

    fulfillmentService()->handlePaymentPaid($payment);

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($order->paid_total_paise->paise())->toBe(150000)
        ->and($inventory->fresh()->on_hand)->toBe(7)
        ->and($inventory->fresh()->reserved)->toBe(0)
        ->and(DownloadPermission::where('order_item_id', $item->id)->exists())->toBeTrue()
        ->and($order->events()->where('type', 'payment_transition')->exists())->toBeTrue();
});

test('marking an already-paid order paid again is a no-op', function () {
    $order = Order::factory()->create(['status' => 'paid', 'paid_total_paise' => 150000]);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'amount_paise' => 150000]);

    fulfillmentService()->handlePaymentPaid($payment);

    expect($order->fresh()->paid_total_paise->paise())->toBe(150000);
});

test('a failed payment logs an event and note without touching order status or stock', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 2]);
    $order = Order::factory()->create(['status' => 'awaiting_payment']);
    StockReservation::factory()->create(['inventory_item_id' => $inventory->id, 'order_id' => $order->id, 'quantity' => 2, 'status' => 'active']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'state' => 'failed', 'failure_reason' => 'card_declined']);

    fulfillmentService()->handlePaymentFailed($payment);

    expect($order->fresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($inventory->fresh()->reserved)->toBe(2)
        ->and($order->events()->where('type', 'payment_transition')->exists())->toBeTrue()
        ->and($order->notes()->where('is_system', true)->exists())->toBeTrue();
});

test('a paid payment dispatches an order-confirmation notification and an invoice job', function () {
    Queue::fake();

    $order = Order::factory()->create(['status' => 'awaiting_payment', 'paid_total_paise' => 0]);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'amount_paise' => 150000]);

    fulfillmentService()->handlePaymentPaid($payment);

    expect(NotificationLog::where('notifiable_id', $order->id)->where('notifiable_type', Order::class)->where('type', 'order_confirmation')->exists())->toBeTrue();
    Queue::assertPushed(GenerateOrderInvoiceJob::class, fn ($job) => $job->orderId === $order->id);
});

test('a failed payment dispatches a payment-failed notification', function () {
    $order = Order::factory()->create(['status' => 'awaiting_payment']);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'state' => 'failed', 'failure_reason' => 'card_declined']);

    fulfillmentService()->handlePaymentFailed($payment);

    $log = NotificationLog::where('notifiable_id', $order->id)->where('notifiable_type', Order::class)->where('type', 'payment_failed')->first();

    expect($log)->not->toBeNull()
        ->and($log->payload['payment_id'])->toBe($payment->id);
});
