<?php

namespace App\Domain\Payments\Callbacks;

use App\Enums\PaymentCallbackDirection;
use App\Enums\PaymentCallbackProcessStatus;
use App\Jobs\ProcessPaymentCallbackJob;
use App\Models\PaymentCallback;
use App\Models\PaymentGateway;

class PaymentCallbackIngestor
{
    /**
     * Stores the raw callback verbatim (verbatim storage + replay is a hard
     * requirement per BUILD_PLAN.md §4.9) and dispatches processing unless
     * it's a duplicate delivery of an already-seen payload.
     */
    public function ingest(
        PaymentGateway $gateway,
        PaymentCallbackDirection $direction,
        array $headers,
        string $body,
        ?string $signature,
        ?string $ip
    ): PaymentCallback {
        $dedupeHash = hash('sha256', "{$gateway->code}|{$direction->value}|{$body}");
        $existing = PaymentCallback::query()->where('dedupe_hash', $dedupeHash)->first();

        $callback = PaymentCallback::create([
            'payment_gateway_id' => $gateway->id,
            'gateway_code' => $gateway->code,
            'direction' => $direction,
            'headers' => $headers,
            'body' => $body,
            'signature' => $signature,
            'ip' => $ip,
            'received_at' => now(),
            'process_status' => $existing !== null ? PaymentCallbackProcessStatus::Duplicate : PaymentCallbackProcessStatus::Pending,
            // dedupe_hash is unique per row, so a duplicate delivery gets a
            // suffixed value purely to satisfy the constraint — replay_of_id
            // is the real pointer back to the original callback.
            'dedupe_hash' => $existing !== null ? $dedupeHash.':dup:'.uniqid('', true) : $dedupeHash,
            'replay_of_id' => $existing?->id,
            'processed_at' => $existing !== null ? now() : null,
        ]);

        if ($existing === null) {
            ProcessPaymentCallbackJob::dispatch($callback->id);
        }

        return $callback;
    }
}
