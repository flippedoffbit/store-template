<?php

namespace App\Domain\Orders\Services;

use App\Domain\Inventory\Services\StockReservationService;
use App\Domain\Orders\Exceptions\OrderAlreadyPaidException;
use App\Domain\Wallet\Services\WalletService;
use App\Enums\ActorType;
use App\Enums\OrderEventType;
use App\Enums\OrderNoteType;
use App\Enums\OrderStatus;
use App\Enums\WalletTransactionType;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class OrderCancellationService
{
    public function __construct(
        private readonly StockReservationService $reservationService,
        private readonly DeliverySlotBookingService $slotBookingService,
        private readonly WalletService $walletService,
    ) {}

    public function cancel(Order $order, string $reason, ?User $actor = null): Order
    {
        if ($order->isPaid()) {
            throw OrderAlreadyPaidException::forOrder($order);
        }

        // Idempotent: cancelling an already-cancelled order must not release
        // stock/coupons/store-credit a second time.
        if ($order->status === OrderStatus::Cancelled) {
            return $order;
        }

        return DB::transaction(function () use ($order, $reason, $actor) {
            $order->status = OrderStatus::Cancelled;
            $order->cancelled_at = now();
            $order->save();

            $this->reservationService->release($order, $reason);
            $this->releaseCouponRedemption($order);
            $this->refundStoreCredit($order);

            if ($order->delivery_slot_id !== null) {
                $this->slotBookingService->release($order->deliverySlot);
            }

            $order->events()->create([
                'type' => OrderEventType::StatusChange,
                'title' => 'Order cancelled',
                'actor_type' => $actor !== null ? ActorType::Admin : ActorType::System,
                'actor_id' => $actor?->id,
                'data' => ['reason' => $reason],
                'created_at' => now(),
            ]);

            $order->notes()->create([
                'type' => OrderNoteType::Private,
                'note' => "Cancelled: {$reason}",
                'author_id' => $actor?->id,
                'is_system' => $actor === null,
                'created_at' => now(),
            ]);

            return $order->fresh();
        });
    }

    /**
     * Hands a cancelled order's coupon use back: deletes the redemption row and
     * decrements used_count, so cancelling an unpaid order doesn't permanently
     * burn the customer's (or the coupon's global) remaining uses. The guarded
     * decrement never drives used_count below zero.
     */
    private function releaseCouponRedemption(Order $order): void
    {
        if ($order->coupon_id === null) {
            return;
        }

        $deleted = CouponRedemption::query()->where('order_id', $order->id)->delete();

        if ($deleted > 0) {
            Coupon::query()
                ->where('id', $order->coupon_id)
                ->where('used_count', '>', 0)
                ->decrement('used_count');
        }
    }

    /**
     * Returns any store credit that had been applied to this order back to the
     * customer's wallet. This is what makes a failed subscription renewal safe
     * to retry: the retry cancels the unpaid order, so the credit it consumed
     * becomes spendable again on the next attempt rather than being lost.
     */
    private function refundStoreCredit(Order $order): void
    {
        if ($order->user_id === null) {
            return;
        }

        $applied = (int) WalletTransaction::query()
            ->where('reference_type', $order->getMorphClass())
            ->where('reference_id', $order->id)
            ->where('type', WalletTransactionType::Debit)
            ->where('source', 'order_payment')
            ->sum('amount_paise');

        if ($applied <= 0) {
            return;
        }

        $this->walletService->credit(
            $order->user,
            Money::ofPaise($applied),
            'order_cancelled',
            $order,
            "Store credit returned from cancelled order {$order->number}",
        );
    }
}
