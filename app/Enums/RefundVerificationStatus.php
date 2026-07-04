<?php

namespace App\Enums;

/**
 * A gateway driver's own verdict on a refund, before it's mapped onto the
 * broader RefundState machine. Not persisted directly.
 */
enum RefundVerificationStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
}
