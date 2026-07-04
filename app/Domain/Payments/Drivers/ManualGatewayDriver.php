<?php

namespace App\Domain\Payments\Drivers;

/**
 * Bank transfer / pay-by-invoice style gateway: an admin confirms payment
 * out of band via ManualReviewService.
 */
class ManualGatewayDriver extends NonAutomatedGatewayDriver {}
