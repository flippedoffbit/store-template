<?php

namespace App\Enums;

/**
 * Shared "who did this" enum for order/payment/refund event and
 * transition logs.
 */
enum ActorType: string
{
    case System = 'system';
    case User = 'user';
    case Admin = 'admin';
    case Gateway = 'gateway';
    case Reconciliation = 'reconciliation';
}
