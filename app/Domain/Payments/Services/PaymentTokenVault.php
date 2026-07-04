<?php

namespace App\Domain\Payments\Services;

use App\Models\PaymentGateway;
use App\Models\PaymentToken;
use App\Models\User;
use Illuminate\Support\Collection;

class PaymentTokenVault
{
    public function store(User $user, PaymentGateway $gateway, array $attributes): PaymentToken
    {
        if ($attributes['is_default'] ?? false) {
            $this->clearDefault($user, $gateway);
        }

        return PaymentToken::create(array_merge($attributes, [
            'user_id' => $user->id,
            'payment_gateway_id' => $gateway->id,
        ]));
    }

    public function setDefault(PaymentToken $token): PaymentToken
    {
        $this->clearDefault($token->user, $token->paymentGateway);
        $token->is_default = true;
        $token->save();

        return $token;
    }

    /**
     * @return Collection<int, PaymentToken>
     */
    public function forUser(User $user, PaymentGateway $gateway): Collection
    {
        return PaymentToken::query()
            ->where('user_id', $user->id)
            ->where('payment_gateway_id', $gateway->id)
            ->get();
    }

    private function clearDefault(User $user, PaymentGateway $gateway): void
    {
        PaymentToken::query()
            ->where('user_id', $user->id)
            ->where('payment_gateway_id', $gateway->id)
            ->where('is_default', true)
            ->update(['is_default' => false]);
    }
}
