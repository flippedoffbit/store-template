<?php

namespace App\Http\Controllers;

use App\Domain\Payments\Callbacks\PaymentCallbackIngestor;
use App\Enums\PaymentCallbackDirection;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Deliberately thin: extract, hand off to the ingestor, ack fast. All
 * signature verification and interpretation happens later, in the queued
 * ProcessPaymentCallbackJob — this endpoint's only job is to capture the
 * raw delivery verbatim before it can be lost.
 */
class PaymentWebhookController extends Controller
{
    public function __construct(private readonly PaymentCallbackIngestor $ingestor) {}

    public function __invoke(Request $request, PaymentGateway $gateway): Response
    {
        $this->ingestor->ingest(
            gateway: $gateway,
            direction: PaymentCallbackDirection::Webhook,
            headers: $request->headers->all(),
            body: $request->getContent(),
            signature: $this->extractSignature($request),
            ip: $request->ip(),
        );

        return response()->noContent();
    }

    private function extractSignature(Request $request): ?string
    {
        foreach (['x-razorpay-signature', 'x-fake-signature', 'x-signature'] as $header) {
            if ($request->hasHeader($header)) {
                return $request->header($header);
            }
        }

        return null;
    }
}
