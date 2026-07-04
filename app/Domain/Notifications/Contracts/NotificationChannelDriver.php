<?php

namespace App\Domain\Notifications\Contracts;

use App\Models\NotificationLog;

interface NotificationChannelDriver
{
    /**
     * Sends (or stubs) the notification described by $log, mutating and
     * saving its status/sent_at/error/provider_response as appropriate.
     */
    public function send(NotificationLog $log): void;
}
