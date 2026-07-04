<?php

namespace App\Domain\Payments\Services;

use App\Domain\Orders\Services\OrderFulfillmentService;
use App\Domain\Payments\StateMachine\PaymentStateMachine;
use App\Domain\Subscriptions\Services\SubscriptionRenewalService;
use App\Enums\ActorType;
use App\Enums\PaymentState;
use App\Models\Payment;
use InvalidArgumentException;

/**
 * Admin-only escalation paths. The mandatory reason and ActorType::Admin
 * attribution land on the PaymentTransition row via the state machine,
 * satisfying the "mandatory reason, audit-logged" requirement the Phase 5
 * Filament manual-review screen will sit on top of.
 */
class ManualReviewService
{
    public function __construct(
        private readonly PaymentStateMachine $machine,
        private readonly OrderFulfillmentService $fulfillment,
        private readonly SubscriptionRenewalService $subscriptionRenewals,
    ) {}

    public function markPaid(Payment $payment, int $actorId, string $reason): Payment
    {
        $this->requireReason($reason);

        $payment = $this->machine->transition($payment, PaymentState::Paid, ActorType::Admin, $actorId, $reason);
        $this->fulfillment->handlePaymentPaid($payment);
        $this->subscriptionRenewals->handlePaymentResolved($payment, PaymentState::Paid);

        return $payment;
    }

    public function markFailed(Payment $payment, int $actorId, string $reason): Payment
    {
        $this->requireReason($reason);

        $payment = $this->machine->transition($payment, PaymentState::Failed, ActorType::Admin, $actorId, $reason);
        $this->fulfillment->handlePaymentFailed($payment);
        $this->subscriptionRenewals->handlePaymentResolved($payment, PaymentState::Failed);

        return $payment;
    }

    private function requireReason(string $reason): void
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A reason is required for manual payment review actions.');
        }
    }
}
