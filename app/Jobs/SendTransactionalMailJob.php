<?php

namespace App\Jobs;

use App\Enums\NotificationLogStatus;
use App\Mail\AbandonedCartReminderMail;
use App\Mail\AdminAlertMail;
use App\Mail\BackInStockMail;
use App\Mail\OrderConfirmationMail;
use App\Mail\PaymentFailedMail;
use App\Mail\ReferralInviteMail;
use App\Mail\RefundProcessedMail;
use App\Mail\ShipmentTrackingMail;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/**
 * Idempotent by design: re-checks status on entry (safe to retry) — a
 * NotificationLog only ever transitions Queued -> Sent|Failed once.
 */
class SendTransactionalMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $notificationLogId) {}

    public function handle(): void
    {
        $log = NotificationLog::find($this->notificationLogId);

        if ($log === null || $log->status !== NotificationLogStatus::Queued) {
            return;
        }

        $notifiable = $log->notifiable;
        $to = $log->payload['to'] ?? $notifiable?->email ?? null;

        if (blank($to)) {
            $log->update(['status' => NotificationLogStatus::Failed, 'error' => 'No recipient email address.']);

            return;
        }

        try {
            Mail::to($to)->send($this->buildMailable($log, $notifiable));
        } catch (Throwable $e) {
            $log->update(['status' => NotificationLogStatus::Failed, 'error' => $e->getMessage()]);

            throw $e;
        }

        $log->update(['status' => NotificationLogStatus::Sent, 'sent_at' => now()]);
    }

    private function buildMailable(NotificationLog $log, mixed $notifiable): Mailable
    {
        return match ($log->type) {
            'order_confirmation' => new OrderConfirmationMail($notifiable),
            'payment_failed' => new PaymentFailedMail($notifiable, isset($log->payload['payment_id']) ? Payment::find($log->payload['payment_id']) : null),
            'shipment_tracking' => new ShipmentTrackingMail($notifiable, Shipment::findOrFail($log->payload['shipment_id'])),
            'refund_processed' => new RefundProcessedMail($notifiable, Refund::findOrFail($log->payload['refund_id'])),
            'admin_manual_review' => new AdminAlertMail('Payment escalated to manual review', $notifiable, $log->payload),
            'admin_import_failure' => new AdminAlertMail('Import batch failed', $notifiable, $log->payload),
            'abandoned_cart_reminder' => new AbandonedCartReminderMail($notifiable),
            'back_in_stock' => new BackInStockMail($notifiable),
            'referral_invite' => new ReferralInviteMail($notifiable),
            default => throw new RuntimeException("Unknown notification type \"{$log->type}\"."),
        };
    }
}
