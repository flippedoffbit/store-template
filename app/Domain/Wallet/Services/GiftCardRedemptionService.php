<?php

namespace App\Domain\Wallet\Services;

use App\Enums\GiftCardStatus;
use App\Enums\GiftCardTransactionType;
use App\Models\GiftCard;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Redeems a gift card's remaining balance into a user's wallet as store
 * credit, which is then spendable at checkout via the existing
 * WalletRedemptionService (`use_store_credit`). This keeps all money-at-order
 * math inside the one wallet path rather than introducing a parallel
 * gift-card tender — the gift card simply becomes store credit.
 */
class GiftCardRedemptionService
{
    public function __construct(private readonly WalletService $wallet) {}

    /**
     * Move the full remaining balance of $giftCard into $user's wallet.
     * Idempotent-safe under concurrency via a row lock on the gift card.
     *
     * @return array{gift_card: GiftCard, credited: Money, wallet_balance: Money}
     */
    public function redeemToWallet(GiftCard $giftCard, User $user): array
    {
        return DB::transaction(function () use ($giftCard, $user): array {
            /** @var GiftCard $card */
            $card = GiftCard::query()->whereKey($giftCard->getKey())->lockForUpdate()->firstOrFail();

            $this->assertRedeemable($card);

            $amount = $card->balance_paise;

            // Credit the wallet first (records a WalletTransaction, source=gift_card).
            $this->wallet->credit($user, $amount, 'gift_card', $card, "Gift card {$card->code} redeemed");

            // Draw the card down to zero and close it.
            $card->transactions()->create([
                'type' => GiftCardTransactionType::Redeem,
                'amount_paise' => $amount,
                'balance_after_paise' => Money::zero(),
                'created_at' => now(),
            ]);

            $card->update([
                'balance_paise' => Money::zero(),
                'status' => GiftCardStatus::Redeemed,
            ]);

            return [
                'gift_card' => $card->fresh(),
                'credited' => $amount,
                'wallet_balance' => $this->wallet->balanceFor($user),
            ];
        });
    }

    private function assertRedeemable(GiftCard $card): void
    {
        if ($card->status !== GiftCardStatus::Active) {
            throw new InvalidArgumentException('This gift card is not active.');
        }

        if ($card->expires_at !== null && $card->expires_at->isPast()) {
            throw new InvalidArgumentException('This gift card has expired.');
        }

        if (! $card->balance_paise->isPositive()) {
            throw new RuntimeException('This gift card has no remaining balance.');
        }
    }
}
