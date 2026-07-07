<?php

namespace App\Domain\Subscriptions\Services;

use App\Domain\Orders\Services\OrderCancellationService;
use App\Domain\Orders\Services\OrderFeeService;
use App\Domain\Payments\Services\PaymentInitiationService;
use App\Domain\Payments\StateMachine\PaymentStateMachine;
use App\Domain\Subscriptions\StateMachine\SubscriptionStateMachine;
use App\Domain\Wallet\Services\WalletRedemptionService;
use App\Enums\ActorType;
use App\Enums\BillingInterval;
use App\Enums\OrderStatus;
use App\Enums\PaymentState;
use App\Enums\SubscriptionRenewalStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionRenewal;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The recurring-billing engine: turns a due SubscriptionRenewal into a charge
 * attempt, and reacts once that charge's payment resolves. Payments belonging
 * to a renewal are recognized generically via handlePaymentResolved(), called
 * from the same 4 sites OrderFulfillmentService is (Subscriptions depends on
 * Orders/Payments, never the reverse).
 */
class SubscriptionRenewalService
{
    private const MAX_RETRY_ATTEMPTS = 3;

    private const RETRY_BACKOFF_DAYS = [1, 3];

    public function __construct(
        private readonly SubscriptionOrderFactory $orderFactory,
        private readonly OrderFeeService $orderFeeService,
        private readonly OrderCancellationService $orderCancellationService,
        private readonly PaymentInitiationService $paymentInitiationService,
        private readonly PaymentStateMachine $paymentStateMachine,
        private readonly SubscriptionStateMachine $subscriptionStateMachine,
        private readonly WalletRedemptionService $walletRedemption,
    ) {}

    public function executeRenewal(SubscriptionRenewal $renewal): void
    {
        DB::transaction(function () use ($renewal) {
            $subscription = $renewal->subscription;

            $previousOrder = $renewal->order;
            if ($previousOrder !== null && ! $previousOrder->isPaid()) {
                $this->orderCancellationService->cancel($previousOrder, 'subscription_renewal_retry');
            }

            $order = $this->orderFactory->createOrderForCycle($subscription);

            if ($subscription->cycles_completed === 0 && $subscription->plan->signup_fee_paise->isPositive()) {
                $this->orderFeeService->addFee($order, 'Signup fee', $subscription->plan->signup_fee_paise);
            }

            $renewal->order_id = $order->id;
            $renewal->status = SubscriptionRenewalStatus::Processing;
            $renewal->save();

            // Consume any store credit (e.g. from an earlier downgrade) before
            // touching the card. If it covers the whole cycle, the renewal is
            // settled outright with no gateway charge.
            $payable = $this->walletRedemption->applyToOrder($order->fresh(), $subscription->user);

            if (! $payable->isPositive()) {
                $this->settleFromStoreCredit($renewal, $order->fresh());

                return;
            }

            $payment = $this->chargeImmediately($order->fresh(), $subscription);

            $renewal->payment_id = $payment->id;
            $renewal->save();
        });
    }

    /**
     * Finalises a renewal that store credit paid in full: the order is marked
     * paid (nothing owed) and the subscription advances exactly as it would
     * after a successful gateway charge.
     */
    private function settleFromStoreCredit(SubscriptionRenewal $renewal, Order $order): void
    {
        $order->update([
            'status' => OrderStatus::Paid,
            'is_editable' => false,
            'paid_total_paise' => $order->grand_total_paise,
        ]);

        $this->handleRenewalPaid($renewal);
    }

    /**
     * Locks the order, initiates payment via the subscription's vaulted
     * token, and hands off to "processing" — the same synchronous steps
     * CheckoutService performs for a cart checkout. Shared with
     * SubscriptionManagementService::changePlan() for one-off proration charges.
     */
    public function chargeImmediately(Order $order, Subscription $subscription): Payment
    {
        $order->update(['is_editable' => false, 'status' => OrderStatus::AwaitingPayment]);

        $gateway = $subscription->paymentToken->paymentGateway;
        $payment = $this->paymentInitiationService->initiate($order, $gateway, $order->grand_total_paise, $subscription->paymentToken);

        return $this->paymentStateMachine->transition($payment, PaymentState::Processing, ActorType::System, null, 'subscription_charge');
    }

    public function handlePaymentResolved(Payment $payment, PaymentState $state): void
    {
        $renewal = SubscriptionRenewal::query()->where('payment_id', $payment->id)->first();

        if ($renewal === null) {
            return;
        }

        match ($state) {
            PaymentState::Paid => $this->handleRenewalPaid($renewal),
            // Expired is treated the same as Failed for dunning purposes — the
            // charge attempt didn't succeed either way.
            PaymentState::Failed, PaymentState::Expired => $this->handleRenewalFailed($renewal, $payment->failure_reason ?? 'expired'),
            default => null,
        };
    }

    private function handleRenewalPaid(SubscriptionRenewal $renewal): void
    {
        if ($renewal->status === SubscriptionRenewalStatus::Paid) {
            return;
        }

        $renewal->status = SubscriptionRenewalStatus::Paid;
        $renewal->processed_at = now();
        $renewal->save();

        $subscription = $renewal->subscription;
        $subscription->current_period_start = $subscription->current_period_end;
        $subscription->current_period_end = $this->advance($subscription->current_period_end, $subscription->plan->billing_interval, $subscription->plan->interval_count);
        $subscription->next_billing_at = $subscription->current_period_end;
        $subscription->cycles_completed++;
        $subscription->save();

        if ($subscription->cancel_at_period_end) {
            $this->subscriptionStateMachine->transition($subscription, SubscriptionStatus::Cancelled);

            return;
        }

        if ($subscription->plan->max_cycles !== null && $subscription->cycles_completed >= $subscription->plan->max_cycles) {
            $this->subscriptionStateMachine->transition($subscription, SubscriptionStatus::Expired);

            return;
        }

        $this->subscriptionStateMachine->transition($subscription, SubscriptionStatus::Active);

        SubscriptionRenewal::create([
            'subscription_id' => $subscription->id,
            'status' => SubscriptionRenewalStatus::Scheduled,
            'attempt' => 1,
            'scheduled_for' => $subscription->next_billing_at,
        ]);
    }

    private function handleRenewalFailed(SubscriptionRenewal $renewal, string $reason): void
    {
        if ($renewal->status === SubscriptionRenewalStatus::Failed) {
            return;
        }

        $subscription = $renewal->subscription;

        if ($renewal->attempt < self::MAX_RETRY_ATTEMPTS) {
            $backoffDays = self::RETRY_BACKOFF_DAYS[$renewal->attempt - 1] ?? end(self::RETRY_BACKOFF_DAYS);

            $renewal->attempt++;
            $renewal->status = SubscriptionRenewalStatus::Retrying;
            $renewal->scheduled_for = now()->addDays($backoffDays);
            $renewal->failure_reason = $reason;
            $renewal->save();

            $this->subscriptionStateMachine->transition($subscription, SubscriptionStatus::PastDue);

            return;
        }

        $renewal->status = SubscriptionRenewalStatus::Failed;
        $renewal->processed_at = now();
        $renewal->failure_reason = $reason;
        $renewal->save();

        $this->subscriptionStateMachine->transition($subscription, SubscriptionStatus::Cancelled);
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
