<?php

namespace App\Enums;

enum NotificationChannel: string
{
    case Mail = 'mail';
    case Whatsapp = 'whatsapp';
    case Sms = 'sms';
    case Database = 'database';
}
