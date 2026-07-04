<?php

namespace App\Domain\Payments\Drivers;

/**
 * Cash on delivery: confirmed on delivery (or by an admin) via
 * ManualReviewService, never by the gateway itself.
 */
class CodGatewayDriver extends NonAutomatedGatewayDriver {}
