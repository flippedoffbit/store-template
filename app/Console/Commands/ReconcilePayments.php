<?php

namespace App\Console\Commands;

use App\Domain\Notifications\Services\NotificationDispatchService;
use App\Domain\Orders\Services\OrderFulfillmentService;
use App\Domain\Payments\Drivers\PaymentGatewayRegistry;
use App\Domain\Payments\Exceptions\IllegalPaymentTransitionException;
use App\Domain\Payments\StateMachine\PaymentStateMachine;
use App\Domain\Subscriptions\Services\SubscriptionRenewalService;
use App\Enums\ActorType;
use App\Enums\NotificationChannel;
use App\Enums\PaymentState;
use App\Enums\PaymentVerificationStatus;
use App\Models\Payment;
use App\Support\StoreSettings;
use Illuminate\Console\Command;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Poll gateways for payments stuck in processing/verifying and escalate stale ones to manual review.';

    private const STALE_AFTER_MINUTES = 15;

    private const MAX_VERIFY_ATTEMPTS = 5;

    public function handle(
        PaymentGatewayRegistry $registry,
        PaymentStateMachine $machine,
        OrderFulfillmentService $fulfillment,
        SubscriptionRenewalService $subscriptionRenewals,
        NotificationDispatchService $notifications,
        StoreSettings $settings,
    ): int {
        $threshold = now()->subMinutes(self::STALE_AFTER_MINUTES);
        $reconciled = 0;

        Payment::query()
            ->whereIn('state', [PaymentState::Processing, PaymentState::Verifying])
            ->where(function ($query) use ($threshold) {
                $query->whereNull('last_verified_at')->orWhere('last_verified_at', '<', $threshold);
            })
            ->cursor()
            ->each(function (Payment $payment) use ($registry, $machine, $fulfillment, $subscriptionRenewals, $notifications, $settings, &$reconciled) {
                $driver = $registry->driverFor($payment->paymentGateway);
                $result = $driver->verify($payment);

                $payment->verify_attempts++;
                $payment->last_verified_at = now();
                $payment->save();

                $targetState = match ($result->status) {
                    PaymentVerificationStatus::Paid => PaymentState::Paid,
                    PaymentVerificationStatus::Failed => PaymentState::Failed,
                    PaymentVerificationStatus::Pending => $payment->verify_attempts >= self::MAX_VERIFY_ATTEMPTS
                        ? PaymentState::ManualReview
                        : null,
                };

                if ($targetState === null) {
                    return;
                }

                try {
                    $payment = $machine->transition(
                        $payment,
                        $targetState,
                        ActorType::Reconciliation,
                        null,
                        $targetState === PaymentState::ManualReview ? 'reconciliation_exhausted' : 'reconciliation_verified'
                    );
                    $reconciled++;

                    match ($targetState) {
                        PaymentState::Paid => $fulfillment->handlePaymentPaid($payment),
                        PaymentState::Failed => $fulfillment->handlePaymentFailed($payment),
                        PaymentState::ManualReview => $notifications->dispatch(
                            NotificationChannel::Mail,
                            $payment,
                            'admin_manual_review',
                            ['to' => $settings->adminAlertEmail(), 'order_id' => $payment->order_id, 'attempts' => $payment->verify_attempts]
                        ),
                        default => null,
                    };
                    $subscriptionRenewals->handlePaymentResolved($payment, $targetState);
                } catch (IllegalPaymentTransitionException) {
                    // Already resolved by another path (e.g. a webhook arrived first) — leave it alone.
                }
            });

        $this->info("Reconciled {$reconciled} payment(s).");

        return self::SUCCESS;
    }
}
