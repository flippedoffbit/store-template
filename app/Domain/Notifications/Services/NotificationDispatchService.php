<?php

namespace App\Domain\Notifications\Services;

use App\Domain\Notifications\Drivers\NotificationChannelRegistry;
use App\Enums\NotificationChannel;
use App\Enums\NotificationLogStatus;
use App\Models\NotificationLog;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class NotificationDispatchService
{
    public function __construct(private readonly NotificationChannelRegistry $registry) {}

    /**
     * Every notification — including mail — passes through here so
     * `notification_logs` stays the single source of truth for what was
     * (attempted to be) sent.
     */
    public function dispatch(NotificationChannel $channel, Model $notifiable, string $type, array $payload = []): NotificationLog
    {
        $log = NotificationLog::create([
            'channel' => $channel,
            'notifiable_type' => $notifiable->getMorphClass(),
            'notifiable_id' => $notifiable->getKey(),
            'type' => $type,
            'status' => NotificationLogStatus::Queued,
            'payload' => $payload,
        ]);

        try {
            $this->registry->driverFor($channel)->send($log);
        } catch (Throwable $e) {
            $log->update(['status' => NotificationLogStatus::Failed, 'error' => $e->getMessage()]);
        }

        return $log->fresh();
    }
}
