<?php

namespace App\Domain\Notifications\Drivers;

use App\Domain\Notifications\Contracts\NotificationChannelDriver;
use App\Jobs\SendTransactionalMailJob;
use App\Models\NotificationLog;

class MailChannelDriver implements NotificationChannelDriver
{
    /**
     * The log stays Queued here — SendTransactionalMailJob is what flips it
     * to Sent/Failed once the mail actually goes out.
     */
    public function send(NotificationLog $log): void
    {
        SendTransactionalMailJob::dispatch($log->id);
    }
}
