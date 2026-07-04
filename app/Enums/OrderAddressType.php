<?php

namespace App\Enums;

enum OrderAddressType: string
{
    case Billing = 'billing';
    case Shipping = 'shipping';
}
