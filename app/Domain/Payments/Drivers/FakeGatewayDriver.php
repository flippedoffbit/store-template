<?php

namespace App\Domain\Payments\Drivers;

use App\Domain\Payments\Contracts\PaymentGatewayDriver;
use App\Domain\Payments\Exceptions\MalformedWebhookException;
use App\Domain\Payments\Gateways\GatewayInitiationResult;
use App\Domain\Payments\Gateways\GatewayRefundResult;
use App\Domain\Payments\Gateways\GatewayVerificationResult;
use App\Domain\Payments\Gateways\WebhookEvent;
use App\Enums\PaymentVerificationStatus;
use App\Enums\RefundVerificationStatus;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Refund;
use Illuminate\Support\Str;

/**
 * Deterministic, test-only gateway. Behavior is driven entirely by
 * `$payment->meta['fake_scenario']` (default "success"), so tests pick an
 * outcome explicitly instead of relying on timing or magic amounts.
 */
class FakeGatewayDriver implements PaymentGatewayDriver
{
    private const SIGNING_SECRET = 'fake-gateway-secret';

    public function __construct(protected readonly PaymentGateway $gateway) {}

    public function initiate(Payment $payment): GatewayInitiationResult
    {
        return new GatewayInitiationResult(
            gatewayPaymentId: 'fake_pay_'.Str::random(16),
            gatewayOrderId: 'fake_order_'.Str::random(16),
        );
    }

    public function verify(Payment $payment): GatewayVerificationResult
    {
        return match ($this->scenario($payment)) {
            'failure' => new GatewayVerificationResult(PaymentVerificationStatus::Failed, failureReason: 'fake_failure'),
            'delayed' => $payment->verify_attempts >= 1
                ? new GatewayVerificationResult(PaymentVerificationStatus::Paid)
                : new GatewayVerificationResult(PaymentVerificationStatus::Pending),
            'never_arrives' => new GatewayVerificationResult(PaymentVerificationStatus::Pending),
            default => new GatewayVerificationResult(PaymentVerificationStatus::Paid),
        };
    }

    public function refund(Refund $refund): GatewayRefundResult
    {
        $scenario = $refund->meta['fake_scenario'] ?? 'success';

        return match ($scenario) {
            'failure' => new GatewayRefundResult(RefundVerificationStatus::Failed, failureReason: 'fake_refund_failure'),
            'pending' => new GatewayRefundResult(RefundVerificationStatus::Pending, gatewayRefundId: 'fake_refund_'.Str::random(16)),
            default => new GatewayRefundResult(RefundVerificationStatus::Completed, gatewayRefundId: 'fake_refund_'.Str::random(16)),
        };
    }

    public function verifySignature(string $body, array $headers): bool
    {
        $signature = $headers['x-fake-signature'][0] ?? '';

        return hash_equals(hash_hmac('sha256', $body, self::SIGNING_SECRET), $signature);
    }

    public function parseWebhook(string $body, array $headers): WebhookEvent
    {
        $data = json_decode($body, true);

        if (! is_array($data) || ! isset($data['gateway_payment_id'], $data['status'])) {
            throw new MalformedWebhookException('Malformed fake gateway payload.');
        }

        return new WebhookEvent(
            gatewayPaymentId: $data['gateway_payment_id'],
            gatewayOrderId: $data['gateway_order_id'] ?? null,
            status: PaymentVerificationStatus::from($data['status']),
            failureReason: $data['failure_reason'] ?? null,
            raw: $data,
        );
    }

    /**
     * Test helper: fabricates a raw webhook payload (headers/body/signature)
     * for one of the FakeGateway scenarios, fed into
     * PaymentCallbackIngestor by tests exercising the ingestion pipeline.
     * Not part of the PaymentGatewayDriver contract.
     */
    public function simulateWebhookPayload(Payment $payment, string $scenario): array
    {
        if ($scenario === 'malformed') {
            $body = '{not-valid-json';
        } else {
            $body = json_encode([
                'gateway_payment_id' => $payment->gateway_payment_id,
                'status' => match ($scenario) {
                    'success', 'delayed', 'duplicate' => PaymentVerificationStatus::Paid->value,
                    'failure' => PaymentVerificationStatus::Failed->value,
                    default => PaymentVerificationStatus::Pending->value,
                },
            ]);
        }

        $signature = hash_hmac('sha256', $body, self::SIGNING_SECRET);

        return [
            'headers' => ['x-fake-signature' => [$signature]],
            'body' => $body,
            'signature' => $signature,
        ];
    }

    private function scenario(Payment $payment): string
    {
        return $payment->meta['fake_scenario'] ?? 'success';
    }
}
