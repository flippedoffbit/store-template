<?php

namespace App\Domain\Payments\Services;

use App\Domain\Inventory\Services\StockReservationService;
use App\Domain\Notifications\Services\NotificationDispatchService;
use App\Domain\Payments\Drivers\PaymentGatewayRegistry;
use App\Domain\Payments\StateMachine\RefundStateMachine;
use App\Domain\Webhooks\Services\WebhookDispatchService;
use App\Enums\ActorType;
use App\Enums\NotificationChannel;
use App\Enums\RefundState;
use App\Enums\RefundVerificationStatus;
use App\Models\OrderItem;
use App\Models\OrderRefundItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Support\Money;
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
            $order = $refund->order;
            $order->refunded_total_paise = $order->refunded_total_paise->add($amount);
            $order->save();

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
