<?php

namespace App\Domain\Payments\StateMachine;

use App\Domain\Payments\Exceptions\IllegalPaymentTransitionException;
use App\Enums\ActorType;
use App\Enums\PaymentState;
use App\Models\Payment;
use App\Models\PaymentTransition;
use Illuminate\Support\Facades\DB;

/**
 * The only place payments.state is allowed to change. Logs every transition
 * to payment_transitions and refuses illegal ones outright.
 */
class PaymentStateMachine
{
    private const TRANSITIONS = [
        'created' => ['initiated', 'failed'],
        'initiated' => ['processing', 'failed', 'expired'],
        'processing' => ['verifying', 'paid', 'failed', 'expired', 'manual_review'],
        'verifying' => ['paid', 'failed', 'expired', 'manual_review'],
        'manual_review' => ['paid', 'failed'],
        'paid' => [],
        'failed' => [],
        'expired' => [],
    ];

    public function transition(
        Payment $payment,
        PaymentState $to,
        ActorType $actorType,
        ?int $actorId = null,
        ?string $reason = null,
        array $context = []
    ): Payment {
        // Cheap early-out on the in-memory state; the authoritative check
        // happens under the row lock below.
        if ($payment->state === $to) {
            return $payment;
        }

        return DB::transaction(function () use ($payment, $to, $actorType, $actorId, $reason, $context) {
            // Re-read the payment under a row lock so two concurrent resolvers
            // (e.g. the webhook job and the reconcile command) can't both pass
            // the guard on a stale `processing` state and each drive the
            // payment to `paid` — which would double-fulfill the order.
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->state === $to) {
                return $payment;
            }

            if (! in_array($to->value, self::TRANSITIONS[$payment->state->value], true)) {
                throw IllegalPaymentTransitionException::from($payment, $to);
            }

            PaymentTransition::create([
                'payment_id' => $payment->id,
                'from_state' => $payment->state,
                'to_state' => $to,
                'actor_type' => $actorType,
                'actor_id' => $actorId,
                'reason' => $reason,
                'context' => $context,
                'created_at' => now(),
            ]);

            $payment->state = $to;
            $this->applyTimestamps($payment, $to, $reason);
            $payment->save();

            return $payment->fresh();
        });
    }

    private function applyTimestamps(Payment $payment, PaymentState $to, ?string $reason): void
    {
        if ($to === PaymentState::Initiated) {
            $payment->initiated_at ??= now();
        } elseif ($to === PaymentState::Paid) {
            $payment->paid_at ??= now();
        } elseif ($to === PaymentState::Failed) {
            $payment->failed_at ??= now();
            $payment->failure_reason ??= $reason;
        }
    }
}
