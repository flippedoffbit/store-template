<?php

namespace App\Domain\Orders\Services;

use App\Domain\Downloads\Services\DownloadPermissionService;
use App\Domain\Inventory\Services\StockReservationService;
use App\Domain\Marketing\Services\ReferralService;
use App\Domain\Notifications\Services\NotificationDispatchService;
use App\Domain\Webhooks\Services\WebhookDispatchService;
use App\Enums\ActorType;
use App\Enums\NotificationChannel;
use App\Enums\OrderEventType;
use App\Enums\OrderNoteType;
use App\Enums\OrderStatus;
use App\Jobs\GenerateOrderInvoiceJob;
use App\Models\AbandonedCart;
use App\Models\Payment;

/**
 * Bridges payment-state resolution to the order: called explicitly at every
 * call site that can move a payment to a terminal state (webhook processing,
 * manual review, reconciliation, expiry), rather than via framework events —
 * matching how RefundService updates its own order total inline.
 */
class OrderFulfillmentService
{
    public function __construct(
        private readonly StockReservationService $reservationService,
        private readonly DownloadPermissionService $downloadPermissionService,
        private readonly NotificationDispatchService $notifications,
        private readonly ReferralService $referrals,
        private readonly WebhookDispatchService $webhooks,
    ) {}

    /**
     * Idempotent on order.status — a redelivered webhook or a reconciliation
     * pass that both resolve the same payment to paid only fulfills once.
     */
    public function handlePaymentPaid(Payment $payment): void
    {
        $order = $payment->order;

        if ($order->status === OrderStatus::Paid) {
            return;
        }

        $order->status = OrderStatus::Paid;
        $order->paid_total_paise = $order->paid_total_paise->add($payment->amount_paise);
        $order->save();

        $this->reservationService->commit($order);
        $this->downloadPermissionService->grantForOrder($order);

        $order->events()->create([
            'type' => OrderEventType::PaymentTransition,
            'title' => 'Payment received',
            'actor_type' => ActorType::System,
            'data' => ['payment_id' => $payment->id],
            'created_at' => now(),
        ]);

        $this->notifications->dispatch(NotificationChannel::Mail, $order, 'order_confirmation');
        GenerateOrderInvoiceJob::dispatch($order->id);
        $this->webhooks->dispatch('order.paid', [
            'order_id' => $order->id,
            'number' => $order->number,
            'status' => $order->status->value,
            'grand_total_paise' => $order->grand_total_paise->paise(),
            'currency' => $order->currency,
        ]);

        $cartId = $order->meta['cart_id'] ?? null;

        if ($cartId !== null) {
            AbandonedCart::query()
                ->where('cart_id', $cartId)
                ->whereNull('recovered_at')
                ->update(['recovered_order_id' => $order->id, 'recovered_at' => now()]);
        }

        $this->referrals->rewardIfFirstPaidOrder($order);
    }

    public function handlePaymentFailed(Payment $payment): void
    {
        $this->logAttemptOutcome($payment, 'Payment attempt failed');
    }

    public function handlePaymentExpired(Payment $payment): void
    {
        $this->logAttemptOutcome($payment, 'Payment attempt expired');
    }

    private function logAttemptOutcome(Payment $payment, string $title): void
    {
        $order = $payment->order;

        $order->events()->create([
            'type' => OrderEventType::PaymentTransition,
            'title' => $title,
            'actor_type' => ActorType::System,
            'data' => ['payment_id' => $payment->id, 'reason' => $payment->failure_reason],
            'created_at' => now(),
        ]);

        $order->notes()->create([
            'type' => OrderNoteType::Private,
            'note' => "{$title} (payment #{$payment->id}): ".($payment->failure_reason ?? 'no reason given'),
            'is_system' => true,
            'created_at' => now(),
        ]);

        $this->notifications->dispatch(NotificationChannel::Mail, $order, 'payment_failed', ['payment_id' => $payment->id]);
    }
}
