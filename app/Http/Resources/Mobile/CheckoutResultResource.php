<?php

namespace App\Http\Resources\Mobile;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\PaymentTransition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The terminal checkout payload. Wraps the freshly created Order and surfaces
 * exactly what the mobile client needs to hand off to (or resume) the gateway:
 * the latest payment attempt, the gateway redirect URL captured on initiation,
 * and the gateway's PUBLIC key only (never the secret).
 *
 * @mixin Order
 */
class CheckoutResultResource extends JsonResource
{
    private ?PaymentGateway $gateway = null;

    public function withGateway(PaymentGateway $gateway): self
    {
        $this->gateway = $gateway;

        return $this;
    }

    public function toArray(Request $request): array
    {
        /** @var Order $order */
        $order = $this->resource;

        /** @var Payment|null $payment */
        $payment = $order->payments->last();

        return [
            'order' => new OrderResource($order),
            'payment' => $payment !== null ? [
                'ulid' => $payment->ulid,
                'gateway_order_id' => $payment->gateway_order_id,
                'gateway_payment_id' => $payment->gateway_payment_id,
                'state' => $payment->state->value,
                'amount' => [
                    'paise' => $payment->amount_paise->paise(),
                    'formatted' => $payment->amount_paise->format(),
                ],
            ] : null,
            'redirect_url' => $this->resolveRedirectUrl($payment),
            'gateway' => $this->gateway !== null ? [
                'code' => $this->gateway->code,
                'driver' => $this->gateway->driver,
                // Public key only — exposed for client-side SDKs (e.g. Razorpay
                // Checkout). The secret never leaves the server.
                'public_key' => $this->gateway->driver === 'razorpay'
                    ? ($this->gateway->credentials['key_id'] ?? null)
                    : null,
            ] : null,
        ];
    }

    private function resolveRedirectUrl(?Payment $payment): ?string
    {
        if ($payment === null) {
            return null;
        }

        $transition = PaymentTransition::query()
            ->where('payment_id', $payment->id)
            ->orderByDesc('id')
            ->get()
            ->first(fn (PaymentTransition $t) => isset($t->context['redirect_url']));

        return $transition->context['redirect_url'] ?? null;
    }
}
