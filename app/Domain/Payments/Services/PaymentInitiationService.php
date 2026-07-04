<?php

namespace App\Domain\Payments\Services;

use App\Domain\Payments\Drivers\PaymentGatewayRegistry;
use App\Domain\Payments\StateMachine\PaymentStateMachine;
use App\Enums\ActorType;
use App\Enums\PaymentState;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\PaymentToken;
use App\Support\Money;
use App\Support\StoreSettings;
use Illuminate\Support\Str;

class PaymentInitiationService
{
    public function __construct(
        private readonly PaymentGatewayRegistry $registry,
        private readonly PaymentStateMachine $machine,
        private readonly StoreSettings $settings,
    ) {}

    public function initiate(
        Order $order,
        PaymentGateway $gateway,
        Money $amount,
        ?PaymentToken $token = null,
        bool $isPartial = false,
        ?Money $deposit = null,
    ): Payment {
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_gateway_id' => $gateway->id,
            'gateway_code' => $gateway->code,
            'state' => PaymentState::Created,
            'amount_paise' => $amount,
            'currency' => $order->currency,
            'idempotency_key' => (string) Str::ulid(),
            'payment_token_id' => $token?->id,
            'is_partial' => $isPartial,
            'deposit_paise' => $deposit,
            'attempt_number' => $order->payments()->count() + 1,
            'expires_at' => now()->addMinutes($this->settings->paymentTtlMinutes()),
        ]);

        $driver = $this->registry->driverFor($gateway);
        $result = $driver->initiate($payment);

        $payment->forceFill([
            'gateway_payment_id' => $result->gatewayPaymentId,
            'gateway_order_id' => $result->gatewayOrderId,
        ])->save();

        return $this->machine->transition(
            $payment,
            PaymentState::Initiated,
            ActorType::System,
            null,
            'gateway_initiated',
            $result->redirectUrl !== null ? ['redirect_url' => $result->redirectUrl] : []
        );
    }
}
