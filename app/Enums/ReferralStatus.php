<?php

namespace App\Enums;

enum ReferralStatus: string
{
    case Pending = 'pending';
    case Converted = 'converted';
    case Rewarded = 'rewarded';
}
