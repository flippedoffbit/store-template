<?php

use App\Domain\Notifications\Services\NotificationDispatchService;
use App\Enums\NotificationChannel;
use App\Enums\NotificationLogStatus;
use App\Jobs\SendTransactionalMailJob;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('mail channel creates a Queued log and dispatches the mail job', function () {
    Queue::fake();

    $order = Order::factory()->create();

    $log = app(NotificationDispatchService::class)->dispatch(NotificationChannel::Mail, $order, 'order_confirmation');

    expect($log->status)->toBe(NotificationLogStatus::Queued)
        ->and($log->notifiable_type)->toBe(Order::class)
        ->and($log->notifiable_id)->toBe($order->id)
        ->and($log->type)->toBe('order_confirmation');

    Queue::assertPushed(SendTransactionalMailJob::class, fn ($job) => $job->notificationLogId === $log->id);
});

test('whatsapp channel is an immediate log-only stub', function () {
    $order = Order::factory()->create();

    $log = app(NotificationDispatchService::class)->dispatch(NotificationChannel::Whatsapp, $order, 'order_confirmation');

    expect($log->status)->toBe(NotificationLogStatus::Sent)
        ->and($log->provider_response['stub'])->toBeTrue();
});

test('sms channel is an immediate log-only stub', function () {
    $order = Order::factory()->create();

    $log = app(NotificationDispatchService::class)->dispatch(NotificationChannel::Sms, $order, 'order_confirmation');

    expect($log->status)->toBe(NotificationLogStatus::Sent)
        ->and($log->provider_response['stub'])->toBeTrue();
});

test('payload is stored verbatim on the log', function () {
    $order = Order::factory()->create();

    $log = app(NotificationDispatchService::class)->dispatch(
        NotificationChannel::Whatsapp,
        $order,
        'shipment_tracking',
        ['shipment_id' => 42]
    );

    expect($log->payload)->toBe(['shipment_id' => 42]);
});
