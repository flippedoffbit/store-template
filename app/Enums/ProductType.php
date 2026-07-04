<?php

namespace App\Enums;

enum ProductType: string
{
    case Simple = 'simple';
    case Variable = 'variable';
    case Grouped = 'grouped';
    case External = 'external';
    case Bundle = 'bundle';
    case Subscription = 'subscription';
    case Digital = 'digital';
}
