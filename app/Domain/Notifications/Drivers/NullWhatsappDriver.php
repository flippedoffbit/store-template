<?php

namespace App\Domain\Notifications\Drivers;

use App\Domain\Notifications\Contracts\NotificationChannelDriver;
use App\Enums\NotificationLogStatus;
use App\Models\NotificationLog;

/**
 * Pluggable point for a future real WhatsApp driver. For now every
 * notification on this channel is immediately marked Sent with a stub
 * provider_response, so the admin log never shows a permanently-Queued row.
 */
class NullWhatsappDriver implements NotificationChannelDriver
{
    public function send(NotificationLog $log): void
    {
        $log->update([
            'status' => NotificationLogStatus::Sent,
            'sent_at' => now(),
            'provider_response' => ['stub' => true, 'note' => 'No live WhatsApp driver configured.'],
        ]);
    }
}
