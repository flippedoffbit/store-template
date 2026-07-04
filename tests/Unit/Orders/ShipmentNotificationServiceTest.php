<?php

use App\Domain\Orders\Services\ShipmentNotificationService;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a shipment with tracking and a shipped-ish status dispatches a notification once', function () {
    $order = Order::factory()->create();
    $shipment = Shipment::factory()->create(['order_id' => $order->id, 'tracking_number' => 'TRACK123', 'status' => 'in_transit']);

    app(ShipmentNotificationService::class)->notifyIfShipped($shipment);

    expect(NotificationLog::where('notifiable_id', $order->id)->where('notifiable_type', Order::class)->where('type', 'shipment_tracking')->count())->toBe(1)
        ->and($shipment->fresh()->meta['tracking_notified_at'])->not->toBeNull();

    app(ShipmentNotificationService::class)->notifyIfShipped($shipment->fresh());

    expect(NotificationLog::where('notifiable_id', $order->id)->where('type', 'shipment_tracking')->count())->toBe(1);
});

test('a shipment without a tracking number does not notify', function () {
    $order = Order::factory()->create();
    $shipment = Shipment::factory()->create(['order_id' => $order->id, 'tracking_number' => null, 'status' => 'in_transit']);

    app(ShipmentNotificationService::class)->notifyIfShipped($shipment);

    expect(NotificationLog::where('notifiable_id', $order->id)->where('type', 'shipment_tracking')->exists())->toBeFalse();
});

test('a pending shipment does not notify', function () {
    $order = Order::factory()->create();
    $shipment = Shipment::factory()->create(['order_id' => $order->id, 'tracking_number' => 'TRACK123', 'status' => 'pending']);

    app(ShipmentNotificationService::class)->notifyIfShipped($shipment);

    expect(NotificationLog::where('notifiable_id', $order->id)->where('type', 'shipment_tracking')->exists())->toBeFalse();
});
