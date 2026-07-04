<?php

namespace App\Domain\Orders\Services;

use App\Domain\Inventory\Services\StockReservationService;
use App\Domain\Orders\Exceptions\OrderAlreadyPaidException;
use App\Enums\ActorType;
use App\Enums\OrderEventType;
use App\Enums\OrderNoteType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderCancellationService
{
    public function __construct(
        private readonly StockReservationService $reservationService,
        private readonly DeliverySlotBookingService $slotBookingService,
    ) {}

    public function cancel(Order $order, string $reason, ?User $actor = null): Order
    {
        if ($order->isPaid()) {
            throw OrderAlreadyPaidException::forOrder($order);
        }

        return DB::transaction(function () use ($order, $reason, $actor) {
            $order->status = OrderStatus::Cancelled;
            $order->cancelled_at = now();
            $order->save();

            $this->reservationService->release($order, $reason);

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
}
