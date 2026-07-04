<?php

namespace App\Enums;

enum ImportDriver: string
{
    case Csv = 'csv';
    case Json = 'json';
    case ScraperApi = 'scraper_api';
}
