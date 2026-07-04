<?php

namespace App\Console\Commands;

use App\Domain\Notifications\Services\NotificationDispatchService;
use App\Enums\NotificationChannel;
use App\Models\AbandonedCart;
use App\Support\StoreSettings;
use Illuminate\Console\Command;

class SendAbandonedCartReminders extends Command
{
    protected $signature = 'carts:send-abandoned-reminders';

    protected $description = 'Send recovery reminder emails for abandoned carts, with backoff between attempts.';

    /**
     * Hours to wait before reminder N+1, measured from the previous
     * reminder (or from abandonment, for the first one).
     */
    private const BACKOFF_HOURS = [1, 24, 72];

    public function handle(StoreSettings $settings, NotificationDispatchService $notifications): int
    {
        $maxReminders = $settings->abandonedCartMaxReminders();
        $sent = 0;

        AbandonedCart::query()
            ->whereNull('recovered_at')
            ->whereNotNull('email')
            ->where('reminders_sent', '<', $maxReminders)
            ->cursor()
            ->each(function (AbandonedCart $abandonedCart) use ($notifications, &$sent) {
                $backoffHours = self::BACKOFF_HOURS[$abandonedCart->reminders_sent] ?? array_slice(self::BACKOFF_HOURS, -1)[0];
                $dueAt = ($abandonedCart->last_reminder_at ?? $abandonedCart->created_at)->addHours($backoffHours);

                if (now()->lessThan($dueAt)) {
                    return;
                }

                $notifications->dispatch(NotificationChannel::Mail, $abandonedCart, 'abandoned_cart_reminder');

                $abandonedCart->increment('reminders_sent');
                $abandonedCart->update(['last_reminder_at' => now()]);
                $sent++;
            });

        $this->info("Sent {$sent} abandoned cart reminder(s).");

        return self::SUCCESS;
    }
}
