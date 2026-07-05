<?php

namespace App\Domain\Wallet\Services;

use App\Enums\LoyaltyTransactionType;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyRule;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Awards loyalty points when a configured, active LoyaltyRule matches an
 * event. Earning is entirely rule-driven: with no active rule for an event,
 * nothing happens (so the feature stays dormant until a store owner enables
 * it from the admin). Points are computed as:
 *
 *     points = fixed_points  +  floor(basis_paise / points_per_paise)
 *
 * i.e. `points_per_paise` is read as the paise required to earn one point
 * (e.g. 10000 → 1 point per ₹100 spent) — the only interpretation that works
 * with the integer column. Set either/both fields on the rule.
 *
 * Recognised event keys: `signup`, `order_paid`, `review_submitted`.
 */
class LoyaltyEarningService
{
    /**
     * Award points for $event to $user. `$basis` is the monetary amount that
     * drives the per-spend component (e.g. an order total); `$reference` is
     * the originating model (used for order-level idempotency).
     */
    public function awardForEvent(User $user, string $event, ?Money $basis = null, ?Model $reference = null): ?LoyaltyTransaction
    {
        $rule = LoyaltyRule::query()
            ->where('event', $event)
            ->where('is_active', true)
            ->first();

        if ($rule === null) {
            return null;
        }

        // Order events are idempotent: never award twice for the same order.
        if ($reference instanceof Order
            && LoyaltyTransaction::query()->where('order_id', $reference->id)->where('type', LoyaltyTransactionType::Earn)->exists()) {
            return null;
        }

        $basisPaise = $basis?->paise() ?? 0;
        $perSpend = ((int) $rule->points_per_paise) > 0 ? intdiv($basisPaise, (int) $rule->points_per_paise) : 0;
        $points = (int) $rule->fixed_points + $perSpend;

        if ($points <= 0) {
            return null;
        }

        return DB::transaction(function () use ($user, $event, $points, $reference): LoyaltyTransaction {
            $account = LoyaltyAccount::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['points_balance' => 0, 'lifetime_points' => 0],
            );

            LoyaltyAccount::query()->whereKey($account->getKey())->lockForUpdate()->first();

            $account->increment('points_balance', $points);
            $account->increment('lifetime_points', $points);

            return $account->transactions()->create([
                'type' => LoyaltyTransactionType::Earn,
                'points' => $points,
                'order_id' => $reference instanceof Order ? $reference->id : null,
                'note' => "Earned {$points} points ({$event})",
                'created_at' => now(),
            ]);
        });
    }

    public function awardForPaidOrder(Order $order): ?LoyaltyTransaction
    {
        if ($order->user_id === null) {
            return null; // guest orders earn nothing
        }

        return $this->awardForEvent($order->user, 'order_paid', $order->grand_total_paise, $order);
    }
}
