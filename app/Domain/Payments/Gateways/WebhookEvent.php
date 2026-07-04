<?php

namespace App\Domain\Payments\Gateways;

use App\Enums\PaymentVerificationStatus;

/**
 * A gateway callback payload parsed into a normalized shape, before it's
 * matched to one of our Payment rows.
 */
final class WebhookEvent
{
    public function __construct(
        public readonly ?string $gatewayPaymentId,
        public readonly ?string $gatewayOrderId,
        public readonly PaymentVerificationStatus $status,
        public readonly ?string $failureReason = null,
        public readonly array $raw = [],
    ) {}
}
