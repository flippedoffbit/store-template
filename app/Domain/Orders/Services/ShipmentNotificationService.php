<?php

namespace App\Domain\Orders\Services;

use App\Domain\Notifications\Services\NotificationDispatchService;
use App\Domain\Webhooks\Services\WebhookDispatchService;
use App\Enums\NotificationChannel;
use App\Models\Shipment;

class ShipmentNotificationService
{
    private const SHIPPED_STATUSES = ['label_created', 'in_transit', 'out_for_delivery', 'delivered'];

    public function __construct(
        private readonly NotificationDispatchService $notifications,
        private readonly WebhookDispatchService $webhooks,
    ) {}

    /**
     * Fires once per shipment — idempotency guard lives in
     * shipment.meta['tracking_notified_at'] since a shipment can be edited
     * (e.g. tracking number corrected) after it already notified once.
     */
    public function notifyIfShipped(Shipment $shipment): void
    {
        if (blank($shipment->tracking_number) || ! in_array($shipment->status, self::SHIPPED_STATUSES, true)) {
            return;
        }

        if (($shipment->meta['tracking_notified_at'] ?? null) !== null) {
            return;
        }

        $this->notifications->dispatch(NotificationChannel::Mail, $shipment->order, 'shipment_tracking', ['shipment_id' => $shipment->id]);
        $this->webhooks->dispatch('order.shipped', [
            'order_id' => $shipment->order_id,
            'shipment_id' => $shipment->id,
            'carrier' => $shipment->carrier,
            'tracking_number' => $shipment->tracking_number,
            'status' => $shipment->status,
        ]);

        $shipment->forceFill([
            'meta' => [...($shipment->meta ?? []), 'tracking_notified_at' => now()->toIso8601String()],
        ])->saveQuietly();
    }
}
