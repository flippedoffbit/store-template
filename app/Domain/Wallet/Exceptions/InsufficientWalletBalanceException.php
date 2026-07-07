<?php

namespace App\Domain\Wallet\Exceptions;

use App\Models\User;
use App\Support\Money;
use RuntimeException;

/**
 * Thrown when a debit would drive a wallet negative. Store credit can never go
 * below zero — a spend larger than the balance is a programming/UX error, not
 * something to silently clamp.
 */
class InsufficientWalletBalanceException extends RuntimeException
{
    public static function for(User $user, Money $requested, Money $available): self
    {
        return new self(sprintf(
            'Wallet for user %d has %s available but a debit of %s was requested.',
            $user->id,
            $available->toRupeesString(),
            $requested->toRupeesString(),
        ));
    }
}
