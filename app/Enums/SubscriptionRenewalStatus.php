<?php

namespace App\Enums;

enum SubscriptionRenewalStatus: string
{
    case Scheduled = 'scheduled';
    case Processing = 'processing';
    case Paid = 'paid';
    case Failed = 'failed';
    case Retrying = 'retrying';
}
