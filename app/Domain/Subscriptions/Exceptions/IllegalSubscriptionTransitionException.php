<?php

namespace App\Domain\Subscriptions\Exceptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use RuntimeException;

class IllegalSubscriptionTransitionException extends RuntimeException
{
    public static function from(Subscription $subscription, SubscriptionStatus $to): self
    {
        return new self(
            "Cannot transition subscription #{$subscription->id} from {$subscription->status->value} to {$to->value}."
        );
    }
}
