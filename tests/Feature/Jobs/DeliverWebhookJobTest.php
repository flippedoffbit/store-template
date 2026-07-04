<?php

use App\Enums\WebhookDeliveryStatus;
use App\Jobs\DeliverWebhookJob;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('a successful delivery is signed correctly and marked Success', function () {
    $webhook = Webhook::factory()->create(['delivery_url' => 'https://example.test/webhooks/incoming', 'secret' => 'shh', 'failure_count' => 0]);
    $delivery = WebhookDelivery::factory()->create(['webhook_id' => $webhook->id, 'payload' => ['order_id' => 42]]);

    Http::fake(['example.test/*' => Http::response(['ok' => true], 200)]);

    (new DeliverWebhookJob($delivery->id))->handle();

    $expectedSignature = 'sha256='.hash_hmac('sha256', json_encode(['order_id' => 42]), 'shh');

    Http::assertSent(fn ($request) => $request->hasHeader('X-Webhook-Signature', $expectedSignature));

    $fresh = $delivery->fresh();
    expect($fresh->status)->toBe(WebhookDeliveryStatus::Success)
        ->and($fresh->response_code)->toBe(200)
        ->and($fresh->delivered_at)->not->toBeNull()
        ->and($webhook->fresh()->failure_count)->toBe(0);
});

test('a failing response is marked Failed and increments the failure count', function () {
    $webhook = Webhook::factory()->create(['delivery_url' => 'https://example.test/webhooks/incoming', 'failure_count' => 0]);
    $delivery = WebhookDelivery::factory()->create(['webhook_id' => $webhook->id]);

    Http::fake(['example.test/*' => Http::response(['error' => 'nope'], 500)]);

    (new DeliverWebhookJob($delivery->id))->handle();

    expect($delivery->fresh()->status)->toBe(WebhookDeliveryStatus::Failed)
        ->and($webhook->fresh()->failure_count)->toBe(1);
});

test('a non-Pending delivery is left untouched (idempotent on retry)', function () {
    Http::fake();

    $webhook = Webhook::factory()->create();
    $delivery = WebhookDelivery::factory()->create(['webhook_id' => $webhook->id, 'status' => WebhookDeliveryStatus::Success]);

    (new DeliverWebhookJob($delivery->id))->handle();

    Http::assertNothingSent();
});

test('a missing delivery is a no-op', function () {
    Http::fake();

    (new DeliverWebhookJob(999999))->handle();

    Http::assertNothingSent();
});
