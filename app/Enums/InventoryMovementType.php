<?php

namespace App\Enums;

enum InventoryMovementType: string
{
    case Receipt = 'receipt';
    case Sale = 'sale';
    case ReturnStock = 'return';
    case Adjustment = 'adjustment';
    case Reservation = 'reservation';
    case Release = 'release';
}
