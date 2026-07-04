<?php

namespace App\Enums;

enum OrderEventType: string
{
    case Placed = 'placed';
    case PaymentTransition = 'payment_transition';
    case StatusChange = 'status_change';
    case EmailSent = 'email_sent';
    case Refund = 'refund';
    case Note = 'note';
    case Shipment = 'shipment';
}
