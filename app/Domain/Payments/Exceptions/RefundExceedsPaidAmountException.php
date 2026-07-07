<?php

namespace App\Domain\Payments\Exceptions;

use App\Support\Money;
use RuntimeException;

/**
 * Thrown when a refund (together with all refunds already requested, processing,
 * or completed against the order) would exceed the amount actually captured —
 * the guard that stops a retry or a concurrent admin from over-refunding.
 */
class RefundExceedsPaidAmountException extends RuntimeException
{
    public static function forOrder(int $orderId, Money $requested, Money $alreadyRefunded, Money $paid): self
    {
        return new self(sprintf(
            'Refund of %s on order %d would exceed the paid amount %s (already accounted: %s).',
            $requested->toRupeesString(),
            $orderId,
            $paid->toRupeesString(),
            $alreadyRefunded->toRupeesString(),
        ));
    }
}
