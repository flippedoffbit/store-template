<?php

namespace App\Domain\Payments\Gateways;

use App\Enums\PaymentVerificationStatus;

final class GatewayVerificationResult
{
    public function __construct(
        public readonly PaymentVerificationStatus $status,
        public readonly ?string $failureReason = null,
        public readonly array $meta = [],
    ) {}
}
