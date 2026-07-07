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
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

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
        // Flip the order to Paid under a row lock and only let the resolver
        // that actually performed the flip run the (non-idempotent) side
        // effects below. Without the lock, a webhook and a reconciliation pass
        // resolving the same payment concurrently could both read the order as
        // unpaid and each commit stock, grant downloads, and email twice.
        $order = DB::transaction(function () use ($payment) {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            if ($order->status === OrderStatus::Paid) {
                return null;
            }

            $order->status = OrderStatus::Paid;
            $order->paid_total_paise = $order->paid_total_paise->add($payment->amount_paise);
            $order->save();

            return $order;
        });

        if ($order === null) {
            return;
        }

        $this->runPaidFulfillment($order, $payment->id);
    }

    /**
     * Settles an order that store credit paid in full (its grand total is
     * already zero, so there's nothing for a gateway to charge) and runs the
     * exact same fulfilment as a card payment. Idempotent on order status.
     */
    public function settlePaidByStoreCredit(Order $order): void
    {
        $order = DB::transaction(function () use ($order) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status === OrderStatus::Paid) {
                return null;
            }

            $order->status = OrderStatus::Paid;
            $order->is_editable = false;
            // grand_total is already zero after the applied store credit; the
            // order is settled with nothing owed.
            $order->paid_total_paise = $order->grand_total_paise;
            $order->save();

            return $order;
        });

        if ($order === null) {
            return;
        }

        $this->runPaidFulfillment($order, null);
    }

    /**
     * The side effects every paid order triggers exactly once, regardless of
     * how it was tendered (gateway payment or store credit).
     */
    private function runPaidFulfillment(Order $order, ?int $paymentId): void
    {
        $this->reservationService->commit($order);
        $this->downloadPermissionService->grantForOrder($order);

        $order->events()->create([
            'type' => OrderEventType::PaymentTransition,
            'title' => $paymentId !== null ? 'Payment received' : 'Paid with store credit',
            'actor_type' => ActorType::System,
            'data' => ['payment_id' => $paymentId],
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
