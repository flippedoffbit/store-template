<?php

namespace App\Enums;

enum BundlePriceMode: string
{
    case Inherit = 'inherit';
    case Fixed = 'fixed';
    case Discount = 'discount';
}
