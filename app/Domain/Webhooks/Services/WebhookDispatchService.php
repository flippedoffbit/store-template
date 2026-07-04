<?php

namespace App\Domain\Webhooks\Services;

use App\Enums\WebhookDeliveryStatus;
use App\Jobs\DeliverWebhookJob;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Support\Str;

class WebhookDispatchService
{
    public function dispatch(string $topic, array $payload): void
    {
        Webhook::query()
            ->where('topic', $topic)
            ->where('is_active', true)
            ->cursor()
            ->each(function (Webhook $webhook) use ($payload) {
                $delivery = WebhookDelivery::create([
                    'webhook_id' => $webhook->id,
                    'event_id' => (string) Str::uuid(),
                    'payload' => $payload,
                    'status' => WebhookDeliveryStatus::Pending,
                ]);

                DeliverWebhookJob::dispatch($delivery->id);
            });
    }
}
