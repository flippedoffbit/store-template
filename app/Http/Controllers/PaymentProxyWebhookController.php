<?php

namespace App\Http\Controllers;

use App\Domain\Payments\Callbacks\PaymentCallbackIngestor;
use App\Domain\Payments\Contracts\PaymentProxyTransformer;
use App\Domain\Payments\Proxy\PaymentProxyVerifier;
use App\Enums\PaymentCallbackDirection;
use App\Models\PaymentProxy;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentProxyWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentProxyVerifier $verifier,
        private readonly PaymentCallbackIngestor $ingestor,
    ) {}

    public function __invoke(Request $request, PaymentProxy $proxy): Response
    {
        $body = $request->getContent();
        $headers = $request->headers->all();

        if (! $proxy->is_active || ! $this->verifier->verify($proxy, $body, $headers)) {
            return response()->noContent(401);
        }

        $transformer = app($proxy->transformer_class);
        abort_unless($transformer instanceof PaymentProxyTransformer, 500, 'Invalid proxy transformer.');

        $transformed = $transformer->transform(json_decode($body, true) ?? []);

        $this->ingestor->ingest(
            gateway: $proxy->gateway,
            direction: PaymentCallbackDirection::Proxy,
            headers: $headers,
            body: json_encode($transformed),
            signature: $request->header($proxy->hmac_header),
            ip: $request->ip(),
        );

        return response()->noContent();
    }
}
