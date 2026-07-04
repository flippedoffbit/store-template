<?php

namespace App\Enums;

enum OrderCreatedVia: string
{
    case Storefront = 'storefront';
    case Admin = 'admin';
    case Api = 'api';
    case Import = 'import';
    case Subscription = 'subscription';
}
