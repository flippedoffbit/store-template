<?php

namespace App\Domain\Payments\Services;

use App\Domain\Inventory\Services\StockReservationService;
use App\Domain\Notifications\Services\NotificationDispatchService;
use App\Domain\Payments\Drivers\PaymentGatewayRegistry;
use App\Domain\Payments\Exceptions\RefundExceedsPaidAmountException;
use App\Domain\Payments\StateMachine\RefundStateMachine;
use App\Domain\Webhooks\Services\WebhookDispatchService;
use App\Enums\ActorType;
use App\Enums\NotificationChannel;
use App\Enums\RefundState;
use App\Enums\RefundVerificationStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderRefundItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RefundService
{
    public function __construct(
        private readonly PaymentGatewayRegistry $registry,
        private readonly RefundStateMachine $machine,
        private readonly StockReservationService $reservationService,
        private readonly NotificationDispatchService $notifications,
        private readonly WebhookDispatchService $webhooks,
    ) {}

    /**
     * @param  array<int, array{order_item_id: int, quantity: int, amount_paise: Money, tax_paise?: Money, restock?: bool}>  $lineItems
     */
    public function request(
        Payment $payment,
        Money $amount,
        string $reason,
        ?User $requestedBy = null,
        array $lineItems = [],
        array $meta = []
    ): Refund {
        // Create the refund row under a lock on the order and reject anything
        // that would push the order's total refunds past what was captured.
        // Counting every non-terminal-failed refund (Requested/Processing/
        // Completed) — not just the persisted refunded_total, which only moves
        // on completion — is what stops a retry or a second concurrent admin
        // from over-refunding.
        $refund = DB::transaction(function () use ($payment, $amount, $reason, $requestedBy, $lineItems, $meta) {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            $alreadyAccounted = Money::ofPaise((int) Refund::query()
                ->where('order_id', $order->id)
                ->whereNotIn('state', [RefundState::Failed->value, RefundState::Cancelled->value])
                ->sum('amount_paise'));

            if ($alreadyAccounted->add($amount)->greaterThan($order->paid_total_paise)) {
                throw RefundExceedsPaidAmountException::forOrder(
                    $order->id, $amount, $alreadyAccounted, $order->paid_total_paise
                );
            }

            $refund = Refund::create([
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'amount_paise' => $amount,
                'state' => RefundState::Requested,
                'reason' => $reason,
                'meta' => $meta,
                'requested_by' => $requestedBy?->id,
                'idempotency_key' => (string) Str::ulid(),
            ]);

            foreach ($lineItems as $item) {
                OrderRefundItem::create([
                    'refund_id' => $refund->id,
                    'order_item_id' => $item['order_item_id'],
                    'quantity' => $item['quantity'],
                    'amount_paise' => $item['amount_paise'],
                    'tax_paise' => $item['tax_paise'] ?? Money::zero(),
                    'restock' => $item['restock'] ?? false,
                ]);
            }

            return $refund;
        });

        $driver = $this->registry->driverFor($payment->paymentGateway);
        $result = $driver->refund($refund);

        $refund->forceFill(['gateway_refund_id' => $result->gatewayRefundId])->save();

        // Every refund passes through Processing first — some gateways
        // resolve synchronously, so we may immediately chain into the
        // terminal state, but Requested can never jump straight to it.
        $refund = $this->machine->transition($refund, RefundState::Processing, ActorType::System, $requestedBy?->id, 'gateway_refund_initiated');

        $finalState = match ($result->status) {
            RefundVerificationStatus::Completed => RefundState::Completed,
            RefundVerificationStatus::Failed => RefundState::Failed,
            RefundVerificationStatus::Pending => null,
        };

        if ($finalState !== null) {
            $refund = $this->machine->transition(
                $refund,
                $finalState,
                ActorType::System,
                $requestedBy?->id,
                $result->failureReason ?? 'gateway_refund_result'
            );
        }

        if ($finalState === RefundState::Completed) {
            $order = DB::transaction(function () use ($refund, $amount) {
                $order = Order::query()->lockForUpdate()->findOrFail($refund->order_id);
                $order->refunded_total_paise = $order->refunded_total_paise->add($amount);
                $order->save();

                return $order;
            });
            $refund->setRelation('order', $order);

            foreach ($lineItems as $item) {
                if ($item['restock'] ?? false) {
                    $this->reservationService->restock(OrderItem::findOrFail($item['order_item_id']), $item['quantity'], 'refund');
                }
            }

            $this->notifications->dispatch(NotificationChannel::Mail, $order, 'refund_processed', ['refund_id' => $refund->id]);
            $this->webhooks->dispatch('refund.processed', [
                'refund_id' => $refund->id,
                'order_id' => $order->id,
                'amount_paise' => $amount->paise(),
            ]);
        }

        return $refund;
    }
}
