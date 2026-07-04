<?php

namespace App\Enums;

enum GiftCardStatus: string
{
    case Active = 'active';
    case Redeemed = 'redeemed';
    case Expired = 'expired';
    case Disabled = 'disabled';
}
