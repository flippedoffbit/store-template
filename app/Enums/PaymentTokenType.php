<?php

namespace App\Enums;

enum PaymentTokenType: string
{
    case Card = 'card';
    case Upi = 'upi';
    case Netbanking = 'netbanking';
}
