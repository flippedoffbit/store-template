<?php

namespace App\Domain\Payments\Exceptions;

use App\Enums\RefundState;
use App\Models\Refund;
use RuntimeException;

class IllegalRefundTransitionException extends RuntimeException
{
    public static function from(Refund $refund, RefundState $to): self
    {
        return new self(sprintf(
            'Cannot transition refund %s from "%s" to "%s".',
            $refund->ulid,
            $refund->state->value,
            $to->value,
        ));
    }
}
