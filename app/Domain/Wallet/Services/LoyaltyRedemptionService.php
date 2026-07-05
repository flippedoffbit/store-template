<?php

namespace App\Domain\Wallet\Services;

use App\Enums\LoyaltyTransactionType;
use App\Models\LoyaltyAccount;
use App\Models\User;
use App\Support\Money;
use App\Support\StoreSettings;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Redeems loyalty points into a user's wallet as store credit at the
 * configured rate (settings loyalty.redeem_paise_per_point, default 10 paise
 * = ₹0.10 per point). Like gift-card redemption, points become store credit
 * so all order-time money math stays on the single wallet path.
 */
class LoyaltyRedemptionService
{
    public function __construct(
        private readonly WalletService $wallet,
        private readonly StoreSettings $settings,
    ) {}

    /**
     * Convert $points from the user's loyalty balance into wallet credit.
     *
     * @return array{points_redeemed: int, credited: Money, points_balance: int, wallet_balance: Money}
     */
    public function redeemToWallet(User $user, int $points): array
    {
        if ($points <= 0) {
            throw new InvalidArgumentException('Points to redeem must be positive.');
        }

        return DB::transaction(function () use ($user, $points): array {
            $account = LoyaltyAccount::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($account === null || $account->points_balance < $points) {
                throw new RuntimeException('Insufficient loyalty points.');
            }

            $amount = Money::ofPaise($points * $this->settings->loyaltyRedeemPaisePerPoint());

            $account->decrement('points_balance', $points);

            $account->transactions()->create([
                'type' => LoyaltyTransactionType::Redeem,
                'points' => -$points,
                'note' => "Redeemed {$points} points for store credit",
                'created_at' => now(),
            ]);

            $this->wallet->credit($user, $amount, 'loyalty', $account, "Redeemed {$points} loyalty points");

            return [
                'points_redeemed' => $points,
                'credited' => $amount,
                'points_balance' => $account->fresh()->points_balance,
                'wallet_balance' => $this->wallet->balanceFor($user),
            ];
        });
    }
}
