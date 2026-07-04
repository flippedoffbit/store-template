<?php

namespace App\Domain\Payments\Drivers;

use App\Domain\Payments\Contracts\PaymentGatewayDriver;
use App\Domain\Payments\Gateways\GatewayInitiationResult;
use App\Domain\Payments\Gateways\GatewayRefundResult;
use App\Domain\Payments\Gateways\GatewayVerificationResult;
use App\Domain\Payments\Gateways\WebhookEvent;
use App\Enums\PaymentVerificationStatus;
use App\Enums\RefundVerificationStatus;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Refund;
use RuntimeException;

/**
 * Base for gateways with no automated confirmation channel (bank transfer,
 * cash on delivery): nothing ever calls back, so verify() always reports
 * pending and there's no webhook to parse — an admin (or a delivery event,
 * for COD) has to resolve the payment via ManualReviewService.
 */
abstract class NonAutomatedGatewayDriver implements PaymentGatewayDriver
{
    public function __construct(protected readonly PaymentGateway $gateway) {}

    public function initiate(Payment $payment): GatewayInitiationResult
    {
        return new GatewayInitiationResult;
    }

    public function verify(Payment $payment): GatewayVerificationResult
    {
        return new GatewayVerificationResult(PaymentVerificationStatus::Pending);
    }

    public function refund(Refund $refund): GatewayRefundResult
    {
        return new GatewayRefundResult(RefundVerificationStatus::Pending);
    }

    public function verifySignature(string $body, array $headers): bool
    {
        throw new RuntimeException(static::class.' does not receive webhooks.');
    }

    public function parseWebhook(string $body, array $headers): WebhookEvent
    {
        throw new RuntimeException(static::class.' does not receive webhooks.');
    }
}
