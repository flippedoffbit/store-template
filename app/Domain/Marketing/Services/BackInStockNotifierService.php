<?php

namespace App\Domain\Marketing\Services;

use App\Domain\Notifications\Services\NotificationDispatchService;
use App\Enums\NotificationChannel;
use App\Enums\StockNotificationStatus;
use App\Models\InventoryItem;
use App\Models\StockNotification;

class BackInStockNotifierService
{
    public function __construct(private readonly NotificationDispatchService $notifications) {}

    public function checkAndNotify(InventoryItem $inventory): void
    {
        if ($inventory->available() <= 0) {
            return;
        }

        StockNotification::query()
            ->where('product_variant_id', $inventory->product_variant_id)
            ->where('status', StockNotificationStatus::Pending)
            ->cursor()
            ->each(function (StockNotification $subscription) {
                $this->notifications->dispatch(NotificationChannel::Mail, $subscription, 'back_in_stock');
                $subscription->update(['status' => StockNotificationStatus::Notified, 'notified_at' => now()]);
            });
    }
}
