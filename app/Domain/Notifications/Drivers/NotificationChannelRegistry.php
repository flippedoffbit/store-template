<?php

namespace App\Domain\Notifications\Drivers;

use App\Domain\Notifications\Contracts\NotificationChannelDriver;
use App\Enums\NotificationChannel;
use InvalidArgumentException;

class NotificationChannelRegistry
{
    private const DRIVER_MAP = [
        'mail' => MailChannelDriver::class,
        'whatsapp' => NullWhatsappDriver::class,
        'sms' => NullSmsDriver::class,
    ];

    public function driverFor(NotificationChannel $channel): NotificationChannelDriver
    {
        $class = self::DRIVER_MAP[$channel->value] ?? null;

        if ($class === null) {
            throw new InvalidArgumentException("No notification channel driver registered for \"{$channel->value}\".");
        }

        return new $class;
    }
}
