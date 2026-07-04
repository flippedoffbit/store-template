<?php

namespace App\Domain\Payments\Drivers;

use App\Domain\Payments\Exceptions\MalformedWebhookException;
use App\Domain\Payments\Gateways\GatewayInitiationResult;
use App\Domain\Payments\Gateways\GatewayRefundResult;
use App\Domain\Payments\Gateways\GatewayVerificationResult;
use App\Domain\Payments\Gateways\WebhookEvent;
use App\Enums\PaymentVerificationStatus;
use App\Enums\RefundVerificationStatus;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class RazorpayGatewayDriver extends RedirectGatewayDriver
{
    private const BASE_URL = 'https://api.razorpay.com/v1';

    public function initiate(Payment $payment): GatewayInitiationResult
    {
        $response = $this->client()
            ->post(self::BASE_URL.'/orders', [
                'amount' => $payment->amount_paise->paise(),
                'currency' => $payment->currency,
                'receipt' => $payment->ulid,
            ])
            ->throw();

        $orderId = $response->json('id');

        return new GatewayInitiationResult(
            gatewayOrderId: $orderId,
            redirectUrl: sprintf('%s/checkout/%s', self::BASE_URL, $orderId),
        );
    }

    public function verify(Payment $payment): GatewayVerificationResult
    {
        $response = $this->client()
            ->get(self::BASE_URL."/payments/{$payment->gateway_payment_id}")
            ->throw();

        return new GatewayVerificationResult(match ($response->json('status')) {
            'captured' => PaymentVerificationStatus::Paid,
            'failed' => PaymentVerificationStatus::Failed,
            default => PaymentVerificationStatus::Pending,
        });
    }

    public function refund(Refund $refund): GatewayRefundResult
    {
        $response = $this->client()
            ->post(self::BASE_URL."/payments/{$refund->payment->gateway_payment_id}/refund", [
                'amount' => $refund->amount_paise->paise(),
            ])
            ->throw();

        return new GatewayRefundResult(
            status: match ($response->json('status')) {
                'processed' => RefundVerificationStatus::Completed,
                'failed' => RefundVerificationStatus::Failed,
                default => RefundVerificationStatus::Pending,
            },
            gatewayRefundId: $response->json('id'),
        );
    }

    public function verifySignature(string $body, array $headers): bool
    {
        $signature = $headers['x-razorpay-signature'][0] ?? '';
        $expected = hash_hmac('sha256', $body, (string) ($this->gateway->credentials['webhook_secret'] ?? ''));

        return hash_equals($expected, $signature);
    }

    public function parseWebhook(string $body, array $headers): WebhookEvent
    {
        $data = json_decode($body, true);
        $entity = $data['payload']['payment']['entity'] ?? null;

        if (! is_array($data) || ! is_array($entity) || ! isset($entity['id'], $entity['status'])) {
            throw new MalformedWebhookException('Unrecognized Razorpay webhook payload.');
        }

        return new WebhookEvent(
            gatewayPaymentId: $entity['id'],
            gatewayOrderId: $entity['order_id'] ?? null,
            status: match ($entity['status']) {
                'captured' => PaymentVerificationStatus::Paid,
                'failed' => PaymentVerificationStatus::Failed,
                default => PaymentVerificationStatus::Pending,
            },
            failureReason: $entity['error_description'] ?? null,
            raw: $data,
        );
    }

    private function client(): PendingRequest
    {
        return Http::withBasicAuth(
            (string) ($this->gateway->credentials['key_id'] ?? ''),
            (string) ($this->gateway->credentials['key_secret'] ?? ''),
        );
    }
}
