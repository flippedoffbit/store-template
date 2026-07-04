<?php

namespace App\Enums;

enum ShippingZoneType: string
{
    case Delivery = 'delivery';
    case LocalPickup = 'local_pickup';
}
