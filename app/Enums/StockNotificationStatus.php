<?php

namespace App\Enums;

enum StockNotificationStatus: string
{
    case Pending = 'pending';
    case Notified = 'notified';
    case Cancelled = 'cancelled';
}
