<?php

namespace App\Domain\Payments\Exceptions;

use App\Enums\PaymentState;
use App\Models\Payment;
use RuntimeException;

class IllegalPaymentTransitionException extends RuntimeException
{
    public static function from(Payment $payment, PaymentState $to): self
    {
        return new self(sprintf(
            'Cannot transition payment %s from "%s" to "%s".',
            $payment->ulid,
            $payment->state->value,
            $to->value,
        ));
    }
}
