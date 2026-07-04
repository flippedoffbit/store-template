<?php

namespace App\Domain\Subscriptions\Services;

use App\Domain\Subscriptions\Exceptions\SubscriptionsDisabledException;
use App\Enums\BillingInterval;
use App\Enums\SubscriptionRenewalStatus;
use App\Enums\SubscriptionStatus;
use App\Models\PaymentToken;
use App\Models\ProductVariant;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRenewal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Pennant\Feature;

class SubscriptionSignupService
{
    public function __construct(private readonly SubscriptionRenewalService $renewalService) {}

    /**
     * Trial plans start Trialing and bill nothing until the trial ends — the
     * first SubscriptionRenewal is left Scheduled for the cron to pick up.
     * No-trial plans start Active and are charged immediately.
     */
    public function subscribe(User $user, SubscriptionPlan $plan, ProductVariant $variant, PaymentToken $token, int $quantity = 1): Subscription
    {
        if (! Feature::active('subscriptions')) {
            throw new SubscriptionsDisabledException;
        }

        return DB::transaction(function () use ($user, $plan, $variant, $token, $quantity) {
            $now = now();
            $hasTrial = $plan->trial_days > 0;
            $periodEnd = $hasTrial
                ? $now->copy()->addDays($plan->trial_days)
                : $this->advance($now, $plan->billing_interval, $plan->interval_count);

            $subscription = Subscription::create([
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'payment_token_id' => $token->id,
                'status' => $hasTrial ? SubscriptionStatus::Trialing : SubscriptionStatus::Active,
                'current_period_start' => $now,
                'current_period_end' => $periodEnd,
                'next_billing_at' => $periodEnd,
                'cycles_completed' => 0,
                'cancel_at_period_end' => false,
            ]);

            $subscription->items()->create([
                'product_variant_id' => $variant->id,
                'quantity' => $quantity,
                'unit_price_paise' => $plan->price_paise,
            ]);

            $renewal = SubscriptionRenewal::create([
                'subscription_id' => $subscription->id,
                'status' => SubscriptionRenewalStatus::Scheduled,
                'attempt' => 1,
                'scheduled_for' => $hasTrial ? $periodEnd : $now,
            ]);

            if (! $hasTrial) {
                $this->renewalService->executeRenewal($renewal->fresh());
            }

            return $subscription->fresh(['items', 'renewals']);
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
