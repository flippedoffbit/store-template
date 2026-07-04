<?php

namespace App\Console\Commands;

use App\Domain\Orders\Services\OrderFulfillmentService;
use App\Domain\Payments\Exceptions\IllegalPaymentTransitionException;
use App\Domain\Payments\StateMachine\PaymentStateMachine;
use App\Domain\Subscriptions\Services\SubscriptionRenewalService;
use App\Enums\ActorType;
use App\Enums\PaymentState;
use App\Models\Payment;
use Illuminate\Console\Command;

class ExpirePayments extends Command
{
    protected $signature = 'payments:expire';

    protected $description = 'Expire payments whose TTL has elapsed while still awaiting confirmation.';

    public function handle(PaymentStateMachine $machine, OrderFulfillmentService $fulfillment, SubscriptionRenewalService $subscriptionRenewals): int
    {
        $expired = 0;

        Payment::query()
            ->whereIn('state', [PaymentState::Initiated, PaymentState::Processing, PaymentState::Verifying])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->cursor()
            ->each(function (Payment $payment) use ($machine, $fulfillment, $subscriptionRenewals, &$expired) {
                try {
                    $payment = $machine->transition($payment, PaymentState::Expired, ActorType::System, null, 'ttl_expired');
                    $fulfillment->handlePaymentExpired($payment);
                    $subscriptionRenewals->handlePaymentResolved($payment, PaymentState::Expired);
                    $expired++;
                } catch (IllegalPaymentTransitionException) {
                    // Resolved (e.g. just paid) between the query and the transition — leave it alone.
                }
            });

        $this->info("Expired {$expired} payment(s).");

        return self::SUCCESS;
    }
}
