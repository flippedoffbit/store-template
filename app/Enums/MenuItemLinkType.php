<?php

namespace App\Enums;

enum MenuItemLinkType: string
{
    case Url = 'url';
    case Category = 'category';
    case Page = 'page';
    case Product = 'product';
}
