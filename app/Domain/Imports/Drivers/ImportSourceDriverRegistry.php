<?php

namespace App\Domain\Imports\Drivers;

use App\Domain\Imports\Contracts\ProductImportSourceDriver;
use App\Models\ImportSource;
use InvalidArgumentException;

class ImportSourceDriverRegistry
{
    private const DRIVER_MAP = [
        'csv' => CsvImportDriver::class,
        'json' => JsonImportDriver::class,
        'scraper_api' => ScraperApiImportDriver::class,
    ];

    /**
     * Drivers are stateless here (unlike PaymentGatewayRegistry's drivers,
     * which take the gateway in their constructor) — fetch()/normalize()
     * both already receive the ImportSource explicitly, so there's nothing
     * to inject up front.
     */
    public function driverFor(ImportSource $source): ProductImportSourceDriver
    {
        $class = self::DRIVER_MAP[$source->driver->value] ?? null;

        if ($class === null) {
            throw new InvalidArgumentException("No import driver registered for \"{$source->driver->value}\".");
        }

        return new $class;
    }
}
