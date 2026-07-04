<?php

namespace App\Domain\Wallet\Services;

use App\Enums\WalletTransactionType;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function credit(User $user, Money $amount, string $source, ?Model $reference = null, ?string $note = null): WalletTransaction
    {
        return DB::transaction(function () use ($user, $amount, $source, $reference, $note) {
            $wallet = Wallet::query()->lockForUpdate()->firstOrCreate(
                ['user_id' => $user->id],
                ['balance_paise' => Money::zero()],
            );

            $wallet->balance_paise = $wallet->balance_paise->add($amount);
            $wallet->save();

            return $wallet->transactions()->create([
                'type' => WalletTransactionType::Credit,
                'amount_paise' => $amount,
                'balance_after_paise' => $wallet->balance_paise,
                'source' => $source,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
                'created_at' => now(),
            ]);
        });
    }
}
