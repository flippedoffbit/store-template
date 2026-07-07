<?php

namespace App\Domain\Wallet\Services;

use App\Domain\Orders\Services\OrderFeeService;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;

/**
 * Applies a customer's store credit against an order before it is charged to a
 * gateway. The credit is spent from the wallet and recorded on the order as a
 * negative "Store credit applied" adjustment, so the remaining balance is what
 * the card is actually charged. Standard "account credit consumed first"
 * behaviour for recurring billing.
 */
class WalletRedemptionService
{
    public function __construct(
        private readonly WalletService $wallet,
        private readonly OrderFeeService $fees,
    ) {}

    /**
     * Redeems up to the order's payable amount from the user's store credit and
     * returns the amount still owed afterwards. A no-op (returns the original
     * total) when there is no balance or nothing to pay. The order must be
     * editable.
     */
    public function applyToOrder(Order $order, User $user): Money
    {
        $payable = $order->grand_total_paise;
        $balance = $this->wallet->balanceFor($user);

        if ($balance->isZero() || ! $payable->isPositive()) {
            return $payable;
        }

        $applied = $balance->lessThan($payable) ? $balance : $payable;

        $this->wallet->debit($user, $applied, 'order_payment', $order, "Store credit applied to {$order->number}");
        $this->fees->addFee($order, 'Store credit applied', $applied->negate());

        return $order->fresh()->grand_total_paise;
    }
}
