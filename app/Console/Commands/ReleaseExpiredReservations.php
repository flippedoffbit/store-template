<?php

namespace App\Console\Commands;

use App\Domain\Inventory\Services\StockReservationService;
use App\Enums\StockReservationStatus;
use App\Models\Order;
use App\Models\StockReservation;
use Illuminate\Console\Command;

/**
 * Single mechanism for "release on failure/expiry": a reservation carries its
 * own checkout-window TTL, independent of any particular payment attempt, so
 * an abandoned checkout is released whether the last payment failed, expired,
 * or was never even initiated.
 */
class ReleaseExpiredReservations extends Command
{
    protected $signature = 'inventory:release-expired-reservations';

    protected $description = 'Release stock reservations whose checkout window has lapsed.';

    public function handle(StockReservationService $reservationService): int
    {
        $orderIds = StockReservation::query()
            ->where('status', StockReservationStatus::Active)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->whereNotNull('order_id')
            ->distinct()
            ->pluck('order_id');

        $released = 0;

        Order::query()->whereIn('id', $orderIds)->cursor()->each(function (Order $order) use ($reservationService, &$released) {
            if ($order->isPaid()) {
                return;
            }

            $reservationService->release($order, 'reservation_expired');
            $released++;
        });

        $this->info("Released reservations for {$released} order(s).");

        return self::SUCCESS;
    }
}
