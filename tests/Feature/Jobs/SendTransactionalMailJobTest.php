<?php

use App\Enums\NotificationChannel;
use App\Enums\NotificationLogStatus;
use App\Jobs\SendTransactionalMailJob;
use App\Mail\OrderConfirmationMail;
use App\Models\NotificationLog;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('sends the mailable and marks the log sent', function () {
    Mail::fake();

    $order = Order::factory()->create();
    $log = NotificationLog::create([
        'channel' => NotificationChannel::Mail,
        'notifiable_type' => Order::class,
        'notifiable_id' => $order->id,
        'type' => 'order_confirmation',
        'status' => NotificationLogStatus::Queued,
        'payload' => [],
    ]);

    (new SendTransactionalMailJob($log->id))->handle();

    Mail::assertSent(OrderConfirmationMail::class, fn ($mail) => $mail->order->is($order));
    expect($log->fresh()->status)->toBe(NotificationLogStatus::Sent)
        ->and($log->fresh()->sent_at)->not->toBeNull();
});

test('a log with no recipient email is marked failed without sending', function () {
    Mail::fake();

    $order = Order::factory()->create(['email' => '']);
    $log = NotificationLog::create([
        'channel' => NotificationChannel::Mail,
        'notifiable_type' => Order::class,
        'notifiable_id' => $order->id,
        'type' => 'order_confirmation',
        'status' => NotificationLogStatus::Queued,
        'payload' => [],
    ]);

    (new SendTransactionalMailJob($log->id))->handle();

    Mail::assertNothingSent();
    expect($log->fresh()->status)->toBe(NotificationLogStatus::Failed);
});

test('a non-Queued log is left untouched (idempotent on retry)', function () {
    Mail::fake();

    $order = Order::factory()->create();
    $log = NotificationLog::create([
        'channel' => NotificationChannel::Mail,
        'notifiable_type' => Order::class,
        'notifiable_id' => $order->id,
        'type' => 'order_confirmation',
        'status' => NotificationLogStatus::Sent,
        'sent_at' => now(),
        'payload' => [],
    ]);

    (new SendTransactionalMailJob($log->id))->handle();

    Mail::assertNothingSent();
});

test('a missing log is a no-op', function () {
    Mail::fake();

    (new SendTransactionalMailJob(999999))->handle();

    Mail::assertNothingSent();
});
