<?php

namespace App\Enums;

enum CouponTargetType: string
{
    case Category = 'category';
    case Product = 'product';
    case Variant = 'variant';
}
