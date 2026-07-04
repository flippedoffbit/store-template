<?php

namespace App\Domain\Payments\Gateways;

use App\Enums\RefundVerificationStatus;

final class GatewayRefundResult
{
    public function __construct(
        public readonly RefundVerificationStatus $status,
        public readonly ?string $gatewayRefundId = null,
        public readonly ?string $failureReason = null,
    ) {}
}
