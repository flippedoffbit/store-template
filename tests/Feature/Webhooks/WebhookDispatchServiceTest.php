<?php

use App\Domain\Webhooks\Services\WebhookDispatchService;
use App\Enums\WebhookDeliveryStatus;
use App\Jobs\DeliverWebhookJob;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('dispatch creates a pending delivery and queues the job for every active webhook on the topic', function () {
    Queue::fake();

    $matching = Webhook::factory()->create(['topic' => 'order.paid', 'is_active' => true]);
    Webhook::factory()->create(['topic' => 'order.shipped', 'is_active' => true]);
    $inactive = Webhook::factory()->create(['topic' => 'order.paid', 'is_active' => false]);

    app(WebhookDispatchService::class)->dispatch('order.paid', ['order_id' => 1]);

    $delivery = WebhookDelivery::where('webhook_id', $matching->id)->first();
    expect($delivery)->not->toBeNull()
        ->and($delivery->status)->toBe(WebhookDeliveryStatus::Pending)
        ->and($delivery->payload)->toBe(['order_id' => 1])
        ->and(WebhookDelivery::where('webhook_id', $inactive->id)->exists())->toBeFalse();

    Queue::assertPushed(DeliverWebhookJob::class, fn ($job) => $job->webhookDeliveryId === $delivery->id);
});

test('dispatch is a no-op when no webhooks are registered for the topic', function () {
    Queue::fake();

    app(WebhookDispatchService::class)->dispatch('order.paid', []);

    Queue::assertNotPushed(DeliverWebhookJob::class);
});
