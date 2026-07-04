<?php

namespace App\Domain\Marketing\Services;

use App\Domain\Notifications\Services\NotificationDispatchService;
use App\Domain\Wallet\Services\WalletService;
use App\Enums\NotificationChannel;
use App\Enums\OrderStatus;
use App\Enums\ReferralStatus;
use App\Models\Order;
use App\Models\Referral;
use App\Models\User;
use App\Support\Money;
use App\Support\StoreSettings;
use Illuminate\Support\Str;

class ReferralService
{
    public function __construct(
        private readonly NotificationDispatchService $notifications,
        private readonly WalletService $wallet,
        private readonly StoreSettings $settings,
    ) {}

    public function invite(User $referrer, string $friendEmail): Referral
    {
        $referral = Referral::create([
            'referrer_user_id' => $referrer->id,
            'referred_email' => $friendEmail,
            'code' => $this->generateCode(),
            'status' => ReferralStatus::Pending,
        ]);

        // Referral has no `email` column (it has `referred_email`), so the
        // recipient must be supplied explicitly in the payload.
        $this->notifications->dispatch(NotificationChannel::Mail, $referral, 'referral_invite', ['to' => $friendEmail]);

        return $referral;
    }

    public function linkSignup(Referral $referral, User $newUser): void
    {
        if ($referral->status !== ReferralStatus::Pending || $referral->referred_user_id !== null) {
            return;
        }

        $referral->update(['referred_user_id' => $newUser->id]);
    }

    /**
     * Rewards the referrer the first (and only the first) time the referred
     * user's order is marked paid. Called from
     * OrderFulfillmentService::handlePaymentPaid() after the order's own
     * status has already flipped to Paid, so the "any other paid order"
     * check below correctly excludes only the current order.
     */
    public function rewardIfFirstPaidOrder(Order $order): void
    {
        if ($order->user_id === null) {
            return;
        }

        $referral = Referral::query()
            ->where('referred_user_id', $order->user_id)
            ->where('status', ReferralStatus::Pending)
            ->first();

        if ($referral === null) {
            return;
        }

        $hasEarlierPaidOrder = Order::query()
            ->where('user_id', $order->user_id)
            ->where('status', OrderStatus::Paid)
            ->where('id', '!=', $order->id)
            ->exists();

        if ($hasEarlierPaidOrder) {
            return;
        }

        $reward = Money::ofPaise($this->settings->referralRewardPaise());

        $referral->update([
            'status' => ReferralStatus::Converted,
            'order_id' => $order->id,
            'converted_at' => now(),
            'reward_paise' => $reward,
        ]);

        $this->wallet->credit($referral->referrer, $reward, 'referral_reward', $referral);

        $referral->update(['status' => ReferralStatus::Rewarded]);
    }

    private function generateCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (Referral::query()->where('code', $code)->exists());

        return $code;
    }
}
