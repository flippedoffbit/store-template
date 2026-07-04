<?php

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Marketing\Services\BackInStockNotifierService;
use App\Enums\InventoryMovementType;
use App\Enums\StockReservationStatus;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockReservation;
use App\Support\StoreSettings;
use Illuminate\Support\Facades\DB;

/**
 * The only place `inventory_items.on_hand`/`.reserved` change outside receiving
 * stock. Movement ledger sign convention: negative = stock committed away
 * (reserved or sold), positive = stock freed back up (released or returned).
 */
class StockReservationService
{
    public function __construct(
        private readonly StoreSettings $settings,
        private readonly BackInStockNotifierService $backInStockNotifier,
    ) {}

    /**
     * Reserves stock for every line item of the order that tracks inventory.
     * All-or-nothing: the whole order rolls back on the first shortfall.
     */
    public function reserve(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $items = $order->items()->whereNotNull('product_variant_id')->get();
            $expiresAt = now()->addMinutes($this->settings->checkoutReservationMinutes());

            foreach ($items as $item) {
                $inventory = InventoryItem::query()
                    ->where('product_variant_id', $item->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if ($inventory === null) {
                    continue;
                }

                $available = $inventory->available();

                if (! $inventory->backorderable && $available < $item->quantity) {
                    throw InsufficientStockException::forVariant($item->productVariant, $item->quantity, $available);
                }

                $reservation = StockReservation::create([
                    'inventory_item_id' => $inventory->id,
                    'order_id' => $order->id,
                    'quantity' => $item->quantity,
                    'status' => StockReservationStatus::Active,
                    'expires_at' => $expiresAt,
                ]);

                $inventory->reserved += $item->quantity;
                $inventory->save();

                $this->logMovement($inventory->id, InventoryMovementType::Reservation, -$item->quantity, $reservation);
            }
        });
    }

    /**
     * Converts reservations into an actual sale on payment success: stock
     * leaves on_hand for good. Tolerates a reservation that already expired
     * (a slow gateway resolving after the TTL swept it) by still decrementing
     * on_hand — the sale happened, even if the hold lapsed first.
     */
    public function commit(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $reservations = StockReservation::query()
                ->where('order_id', $order->id)
                ->whereIn('status', [StockReservationStatus::Active, StockReservationStatus::Expired])
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $inventory = InventoryItem::query()->lockForUpdate()->find($reservation->inventory_item_id);

                if ($inventory === null) {
                    continue;
                }

                $inventory->on_hand -= $reservation->quantity;

                if ($reservation->status === StockReservationStatus::Active) {
                    $inventory->reserved -= $reservation->quantity;
                }

                $inventory->save();

                $reservation->status = StockReservationStatus::Committed;
                $reservation->save();

                $this->logMovement($inventory->id, InventoryMovementType::Sale, -$reservation->quantity, $reservation);
            }
        });
    }

    /**
     * Idempotent: only touches reservations still `active`, so releasing an
     * order twice (or one already committed/expired) is a safe no-op.
     */
    public function release(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason) {
            $reservations = StockReservation::query()
                ->where('order_id', $order->id)
                ->where('status', StockReservationStatus::Active)
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $inventory = InventoryItem::query()->lockForUpdate()->find($reservation->inventory_item_id);

                if ($inventory === null) {
                    continue;
                }

                $inventory->reserved -= $reservation->quantity;
                $inventory->save();

                $reservation->status = StockReservationStatus::Released;
                $reservation->released_at = now();
                $reservation->reason = $reason;
                $reservation->save();

                $this->logMovement($inventory->id, InventoryMovementType::Release, $reservation->quantity, $reservation);
            }
        });
    }

    /**
     * Returns refunded units to sellable stock. A no-op for items with no
     * tracked inventory (e.g. digital goods).
     */
    public function restock(OrderItem $item, int $quantity, string $reason): void
    {
        DB::transaction(function () use ($item, $quantity, $reason) {
            $inventory = InventoryItem::query()
                ->where('product_variant_id', $item->product_variant_id)
                ->lockForUpdate()
                ->first();

            if ($inventory === null) {
                return;
            }

            $inventory->on_hand += $quantity;
            $inventory->save();

            InventoryMovement::create([
                'inventory_item_id' => $inventory->id,
                'type' => InventoryMovementType::ReturnStock,
                'quantity' => $quantity,
                'reference_type' => OrderItem::class,
                'reference_id' => $item->id,
                'note' => $reason,
                'created_at' => now(),
            ]);

            $this->backInStockNotifier->checkAndNotify($inventory);
        });
    }

    private function logMovement(int $inventoryItemId, InventoryMovementType $type, int $quantity, StockReservation $reference): void
    {
        InventoryMovement::create([
            'inventory_item_id' => $inventoryItemId,
            'type' => $type,
            'quantity' => $quantity,
            'reference_type' => StockReservation::class,
            'reference_id' => $reference->id,
            'created_at' => now(),
        ]);
    }
}
