<?php

namespace App\Enums;

enum PaymentCallbackProcessStatus: string
{
    case Pending = 'pending';
    case Processed = 'processed';
    case Failed = 'failed';
    case Ignored = 'ignored';
    case Duplicate = 'duplicate';
}
