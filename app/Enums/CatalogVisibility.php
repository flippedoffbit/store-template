<?php

namespace App\Enums;

enum CatalogVisibility: string
{
    case Visible = 'visible';
    case CatalogOnly = 'catalog_only';
    case SearchOnly = 'search_only';
    case Hidden = 'hidden';
}
