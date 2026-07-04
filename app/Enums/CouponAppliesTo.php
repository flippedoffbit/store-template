<?php

namespace App\Enums;

enum CouponAppliesTo: string
{
    case Cart = 'cart';
    case Category = 'category';
    case Product = 'product';
}
