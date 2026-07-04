<?php

namespace App\Domain\Payments\Contracts;

use App\Domain\Payments\Exceptions\MalformedWebhookException;
use App\Domain\Payments\Gateways\GatewayInitiationResult;
use App\Domain\Payments\Gateways\GatewayRefundResult;
use App\Domain\Payments\Gateways\GatewayVerificationResult;
use App\Domain\Payments\Gateways\WebhookEvent;
use App\Models\Payment;
use App\Models\Refund;

interface PaymentGatewayDriver
{
    public function initiate(Payment $payment): GatewayInitiationResult;

    /**
     * Authoritative, server-to-server status check — the only source ever
     * trusted for a redirect-flow return leg.
     */
    public function verify(Payment $payment): GatewayVerificationResult;

    public function refund(Refund $refund): GatewayRefundResult;

    public function verifySignature(string $body, array $headers): bool;

    /**
     * @throws MalformedWebhookException
     */
    public function parseWebhook(string $body, array $headers): WebhookEvent;
}
