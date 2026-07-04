<?php

namespace App\Enums;

/**
 * A gateway driver's own verdict on a payment, before it's mapped onto the
 * broader PaymentState machine. Not persisted directly.
 */
enum PaymentVerificationStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
}
