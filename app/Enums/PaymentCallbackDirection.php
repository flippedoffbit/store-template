<?php

namespace App\Enums;

enum PaymentCallbackDirection: string
{
    case Webhook = 'webhook';
    case Redirect = 'redirect';
    case Proxy = 'proxy';
    case Poll = 'poll';
}
