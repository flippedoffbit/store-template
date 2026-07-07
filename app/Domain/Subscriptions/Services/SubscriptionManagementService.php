<?php

namespace App\Domain\Subscriptions\Services;

use App\Domain\Orders\Services\OrderFeeService;
use App\Domain\Subscriptions\StateMachine\SubscriptionStateMachine;
use App\Domain\Wallet\Services\WalletService;
use App\Enums\BillingInterval;
use App\Enums\SubscriptionRenewalStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRenewal;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

class SubscriptionManagementService
{
    public function __construct(
        private readonly SubscriptionStateMachine $stateMachine,
        private readonly SubscriptionOrderFactory $orderFactory,
        private readonly OrderFeeService $orderFeeService,
        private readonly ProrationCalculator $proration,
        private readonly SubscriptionRenewalService $renewalService,
        private readonly WalletService $walletService,
    ) {}

    /**
     * Nothing has been billed for a still-Scheduled renewal, so it's safe to
     * drop outright rather than track a "skipped" state the schema has no
     * column for.
     */
    public function pause(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription) {
            $this->stateMachine->transition($subscription, SubscriptionStatus::Paused);
            SubscriptionRenewal::query()
                ->where('subscription_id', $subscription->id)
                ->where('status', SubscriptionRenewalStatus::Scheduled)
                ->delete();

            return $subscription->fresh();
        });
    }

    /**
     * Restarts the cycle from now (paused time isn't credited back) and
     * charges immediately for the new period, the same way a no-trial
     * signup charges on the spot.
     */
    public function resume(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription) {
            $this->stateMachine->transition($subscription, SubscriptionStatus::Active);

            $now = now();
            $subscription->loadMissing('plan');
            $periodEnd = $this->advance($now, $subscription->plan->billing_interval, $subscription->plan->interval_count);

            $subscription->update([
                'current_period_start' => $now,
                'current_period_end' => $periodEnd,
                'next_billing_at' => $periodEnd,
                'paused_until' => null,
            ]);

            $renewal = SubscriptionRenewal::create([
                'subscription_id' => $subscription->id,
                'status' => SubscriptionRenewalStatus::Scheduled,
                'attempt' => 1,
                'scheduled_for' => $now,
            ]);

            $this->renewalService->executeRenewal($renewal->fresh());

            return $subscription->fresh();
        });
    }

    /**
     * At-period-end cancellation just flags the subscription — the renewal
     * command finalizes it (no charge, status -> Cancelled) when the current
     * period actually runs out.
     */
    public function cancel(Subscription $subscription, bool $atPeriodEnd = true): Subscription
    {
        if ($atPeriodEnd) {
            $subscription->update(['cancel_at_period_end' => true]);

            return $subscription->fresh();
        }

        return DB::transaction(function () use ($subscription) {
            $this->stateMachine->transition($subscription, SubscriptionStatus::Cancelled);
            SubscriptionRenewal::query()
                ->where('subscription_id', $subscription->id)
                ->whereIn('status', [SubscriptionRenewalStatus::Scheduled, SubscriptionRenewalStatus::Retrying])
                ->delete();

            return $subscription->fresh();
        });
    }

    /**
     * Prorates the remaining time in the current period between the old and new
     * plan price. An upgrade (positive difference) is charged immediately; a
     * downgrade (negative difference) returns the unused value as store credit
     * to the customer's wallet rather than a cash refund — the standard
     * cash-preserving behaviour for subscription downgrades, and what a fresh
     * business almost always wants. Single-item subscriptions only.
     */
    public function changePlan(Subscription $subscription, SubscriptionPlan $newPlan): Subscription
    {
        $subscription->loadMissing('items', 'plan', 'user');

        if ($subscription->items->count() !== 1) {
            throw new LogicException('changePlan only supports single-item subscriptions.');
        }

        return DB::transaction(function () use ($subscription, $newPlan) {
            $item = $subscription->items->first();
            $oldLineTotal = $item->unit_price_paise->multiply($item->quantity);
            $newLineTotal = $newPlan->price_paise->multiply($item->quantity);

            $credit = $this->proration->prorate($oldLineTotal, $subscription->current_period_start, $subscription->current_period_end, now());
            $charge = $this->proration->prorate($newLineTotal, $subscription->current_period_start, $subscription->current_period_end, now());
            $delta = $charge->subtract($credit);
            $planChangeLabel = "Plan change: {$subscription->plan->name} -> {$newPlan->name}";

            if ($delta->isPositive()) {
                $order = $this->orderFactory->createProrationOrder($subscription);
                $this->orderFeeService->addFee($order, $planChangeLabel, $delta);
                $this->renewalService->chargeImmediately($order->fresh(), $subscription);
            } elseif ($delta->isNegative()) {
                $this->walletService->credit(
                    $subscription->user,
                    $delta->negate(),
                    'subscription_downgrade',
                    $subscription,
                    $planChangeLabel,
                );
            }

            $item->update(['unit_price_paise' => $newPlan->price_paise]);
            $subscription->update(['subscription_plan_id' => $newPlan->id]);

            return $subscription->fresh(['items']);
        });
    }

    private function advance(Carbon $date, BillingInterval $interval, int $count): Carbon
    {
        return match ($interval) {
            BillingInterval::Day => $date->copy()->addDays($count),
            BillingInterval::Week => $date->copy()->addWeeks($count),
            BillingInterval::Month => $date->copy()->addMonths($count),
            BillingInterval::Year => $date->copy()->addYears($count),
        };
    }
}
