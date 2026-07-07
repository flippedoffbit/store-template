<?php

namespace App\Domain\Wallet\Services;

use App\Domain\Wallet\Exceptions\InsufficientWalletBalanceException;
use App\Enums\WalletTransactionType;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WalletService
{
    public function credit(User $user, Money $amount, string $source, ?Model $reference = null, ?string $note = null): WalletTransaction
    {
        if (! $amount->isPositive()) {
            throw new InvalidArgumentException('Wallet credit amount must be positive.');
        }

        return DB::transaction(function () use ($user, $amount, $source, $reference, $note) {
            $wallet = Wallet::query()->lockForUpdate()->firstOrCreate(
                ['user_id' => $user->id],
                ['balance_paise' => Money::zero()],
            );

            $wallet->balance_paise = $wallet->balance_paise->add($amount);
            $wallet->save();

            return $this->record($wallet, WalletTransactionType::Credit, $amount, $source, $reference, $note);
        });
    }

    /**
     * Spends store credit. Refuses to overdraw — a debit larger than the
     * current balance throws rather than leaving a negative wallet. The wallet
     * row is locked for the read-modify-write so concurrent debits can't both
     * spend the same balance.
     */
    public function debit(User $user, Money $amount, string $source, ?Model $reference = null, ?string $note = null): WalletTransaction
    {
        if (! $amount->isPositive()) {
            throw new InvalidArgumentException('Wallet debit amount must be positive.');
        }

        return DB::transaction(function () use ($user, $amount, $source, $reference, $note) {
            $wallet = Wallet::query()->lockForUpdate()->firstOrCreate(
                ['user_id' => $user->id],
                ['balance_paise' => Money::zero()],
            );

            if ($wallet->balance_paise->lessThan($amount)) {
                throw InsufficientWalletBalanceException::for($user, $amount, $wallet->balance_paise);
            }

            $wallet->balance_paise = $wallet->balance_paise->subtract($amount);
            $wallet->save();

            return $this->record($wallet, WalletTransactionType::Debit, $amount, $source, $reference, $note);
        });
    }

    /**
     * The user's current store-credit balance — zero when they have no wallet
     * yet, so callers never have to null-check.
     */
    public function balanceFor(User $user): Money
    {
        return Wallet::query()->where('user_id', $user->id)->first()?->balance_paise ?? Money::zero();
    }

    private function record(Wallet $wallet, WalletTransactionType $type, Money $amount, string $source, ?Model $reference, ?string $note): WalletTransaction
    {
        return $wallet->transactions()->create([
            'type' => $type,
            'amount_paise' => $amount,
            'balance_after_paise' => $wallet->balance_paise,
            'source' => $source,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
