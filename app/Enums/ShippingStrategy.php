<?php

namespace App\Enums;

enum ShippingStrategy: string
{
    case Flat = 'flat';
    case Weight = 'weight';
    case CartValue = 'cart_value';
}
