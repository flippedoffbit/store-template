<?php

use App\Domain\Notifications\Contracts\NotificationChannelDriver;
use App\Domain\Notifications\Drivers\MailChannelDriver;
use App\Domain\Notifications\Drivers\NotificationChannelRegistry;
use App\Domain\Notifications\Drivers\NullSmsDriver;
use App\Domain\Notifications\Drivers\NullWhatsappDriver;
use App\Enums\NotificationChannel;

test('the mail channel resolves to the mail driver', function () {
    expect(app(NotificationChannelRegistry::class)->driverFor(NotificationChannel::Mail))
        ->toBeInstanceOf(MailChannelDriver::class)
        ->toBeInstanceOf(NotificationChannelDriver::class);
});

test('the whatsapp channel resolves to the null whatsapp driver', function () {
    expect(app(NotificationChannelRegistry::class)->driverFor(NotificationChannel::Whatsapp))
        ->toBeInstanceOf(NullWhatsappDriver::class);
});

test('the sms channel resolves to the null sms driver', function () {
    expect(app(NotificationChannelRegistry::class)->driverFor(NotificationChannel::Sms))
        ->toBeInstanceOf(NullSmsDriver::class);
});

test('a channel without a registered driver throws', function () {
    expect(fn () => app(NotificationChannelRegistry::class)->driverFor(NotificationChannel::Database))
        ->toThrow(InvalidArgumentException::class);
});
