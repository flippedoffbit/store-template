<?php

namespace App\Jobs;

use App\Enums\WebhookDeliveryStatus;
use App\Models\WebhookDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Idempotent by design: re-checks status on entry (safe to retry) — a
 * WebhookDelivery only ever transitions Pending -> Success|Failed once. No
 * retry loop for v1 — `attempt` stays at its default.
 */
class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $webhookDeliveryId) {}

    public function handle(): void
    {
        $delivery = WebhookDelivery::find($this->webhookDeliveryId);

        if ($delivery === null || $delivery->status !== WebhookDeliveryStatus::Pending) {
            return;
        }

        $webhook = $delivery->webhook;
        $body = json_encode($delivery->payload);
        $signature = 'sha256='.hash_hmac('sha256', $body, $webhook->secret);
        $start = microtime(true);

        try {
            $response = Http::withHeaders([
                'X-Webhook-Signature' => $signature,
                'X-Webhook-Event' => $delivery->event_id,
                'X-Webhook-Topic' => $webhook->topic,
            ])->timeout(10)->withBody($body, 'application/json')->post($webhook->delivery_url);

            $ok = $response->successful();

            $delivery->update([
                'status' => $ok ? WebhookDeliveryStatus::Success : WebhookDeliveryStatus::Failed,
                'response_code' => $response->status(),
                'response_body' => Str::limit($response->body(), 5000),
                'duration_ms' => (int) ((microtime(true) - $start) * 1000),
                'delivered_at' => $ok ? now() : null,
            ]);

            if (! $ok) {
                $webhook->increment('failure_count');
            }
        } catch (Throwable $e) {
            $delivery->update(['status' => WebhookDeliveryStatus::Failed, 'response_body' => $e->getMessage()]);
            $webhook->increment('failure_count');
        }
    }
}
