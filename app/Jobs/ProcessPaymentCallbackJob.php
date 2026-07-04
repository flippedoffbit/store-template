<?php

namespace App\Jobs;

use App\Domain\Orders\Services\OrderFulfillmentService;
use App\Domain\Payments\Drivers\PaymentGatewayRegistry;
use App\Domain\Payments\Exceptions\IllegalPaymentTransitionException;
use App\Domain\Payments\Exceptions\MalformedWebhookException;
use App\Domain\Payments\Gateways\WebhookEvent;
use App\Domain\Payments\StateMachine\PaymentStateMachine;
use App\Domain\Subscriptions\Services\SubscriptionRenewalService;
use App\Enums\ActorType;
use App\Enums\PaymentCallbackDirection;
use App\Enums\PaymentCallbackProcessStatus;
use App\Enums\PaymentState;
use App\Enums\PaymentVerificationStatus;
use App\Models\Payment;
use App\Models\PaymentCallback;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Idempotent by design: re-checks process_status on entry (safe to retry),
 * and PaymentStateMachine no-ops a same-state "transition" (safe if two
 * deliveries both resolve to the same outcome).
 */
class ProcessPaymentCallbackJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $paymentCallbackId) {}

    public function handle(
        PaymentGatewayRegistry $registry,
        PaymentStateMachine $machine,
        OrderFulfillmentService $fulfillment,
        SubscriptionRenewalService $subscriptionRenewals,
    ): void {
        $callback = PaymentCallback::find($this->paymentCallbackId);

        if ($callback === null || $callback->process_status !== PaymentCallbackProcessStatus::Pending) {
            return;
        }

        $driver = $registry->driverFor($callback->paymentGateway);

        // Proxy deliveries are already authenticated (via the proxy's own
        // HMAC contract) before they ever reach the ingestor — the origin
        // gateway's native verifySignature() has nothing to check against
        // proxy-relay headers and would always fail spuriously here.
        $signatureValid = $callback->direction === PaymentCallbackDirection::Proxy
            || $driver->verifySignature($callback->body, $callback->headers);
        $callback->signature_valid = $signatureValid;

        if (! $signatureValid) {
            $this->finish($callback, PaymentCallbackProcessStatus::Failed, 'Invalid signature.');

            return;
        }

        try {
            $event = $driver->parseWebhook($callback->body, $callback->headers);
        } catch (MalformedWebhookException $e) {
            $this->finish($callback, PaymentCallbackProcessStatus::Failed, $e->getMessage());

            return;
        }

        $payment = $this->resolvePayment($event);

        if ($payment === null) {
            $this->finish($callback, PaymentCallbackProcessStatus::Ignored, 'No matching payment found.');

            return;
        }

        $callback->payment_id = $payment->id;

        // Redirect return legs are never trusted directly — always re-verify server-to-server.
        $status = $callback->direction === PaymentCallbackDirection::Redirect
            ? $driver->verify($payment)->status
            : $event->status;

        $targetState = match ($status) {
            PaymentVerificationStatus::Paid => PaymentState::Paid,
            PaymentVerificationStatus::Failed => PaymentState::Failed,
            PaymentVerificationStatus::Pending => PaymentState::Processing,
        };

        try {
            $payment = $machine->transition(
                $payment,
                $targetState,
                ActorType::Gateway,
                null,
                "callback:{$callback->ulid}",
                ['callback_id' => $callback->id]
            );
        } catch (IllegalPaymentTransitionException $e) {
            $this->finish($callback, PaymentCallbackProcessStatus::Ignored, $e->getMessage());

            return;
        }

        match ($targetState) {
            PaymentState::Paid => $fulfillment->handlePaymentPaid($payment),
            PaymentState::Failed => $fulfillment->handlePaymentFailed($payment),
            default => null,
        };
        $subscriptionRenewals->handlePaymentResolved($payment, $targetState);

        $this->finish($callback, PaymentCallbackProcessStatus::Processed);
    }

    private function resolvePayment(WebhookEvent $event): ?Payment
    {
        if ($event->gatewayPaymentId !== null) {
            $payment = Payment::query()->where('gateway_payment_id', $event->gatewayPaymentId)->first();

            if ($payment !== null) {
                return $payment;
            }
        }

        if ($event->gatewayOrderId !== null) {
            return Payment::query()->where('gateway_order_id', $event->gatewayOrderId)->first();
        }

        return null;
    }

    private function finish(PaymentCallback $callback, PaymentCallbackProcessStatus $status, ?string $error = null): void
    {
        $callback->process_status = $status;
        $callback->processed_at = now();
        $callback->error = $error;
        $callback->save();
    }
}
