<?php

namespace App\Domain\Subscriptions\StateMachine;

use App\Domain\Subscriptions\Exceptions\IllegalSubscriptionTransitionException;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;

/**
 * Validates subscription status transitions. Unlike PaymentStateMachine/
 * RefundStateMachine, there's no subscription_transitions table in the
 * schema, so this only guards against illegal moves — it doesn't persist an
 * audit trail beyond the status column itself.
 */
class SubscriptionStateMachine
{
    private const TRANSITIONS = [
        'trialing' => ['active', 'past_due', 'cancelled', 'expired'],
        'active' => ['past_due', 'paused', 'cancelled', 'expired'],
        'past_due' => ['active', 'cancelled', 'expired'],
        'paused' => ['active', 'cancelled'],
        'cancelled' => [],
        'expired' => [],
    ];

    public function transition(Subscription $subscription, SubscriptionStatus $to): Subscription
    {
        if ($subscription->status === $to) {
            return $subscription;
        }

        if (! in_array($to->value, self::TRANSITIONS[$subscription->status->value], true)) {
            throw IllegalSubscriptionTransitionException::from($subscription, $to);
        }

        $subscription->status = $to;

        if ($to === SubscriptionStatus::Cancelled) {
            $subscription->cancelled_at ??= now();
        }

        $subscription->save();

        return $subscription->fresh();
    }
}
