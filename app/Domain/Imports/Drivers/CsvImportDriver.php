<?php

namespace App\Domain\Imports\Drivers;

use App\Domain\Imports\Contracts\ProductImportSourceDriver;
use App\Domain\Imports\Drivers\Concerns\MapsFieldsFromConfig;
use App\Models\ImportSource;
use RuntimeException;

class CsvImportDriver implements ProductImportSourceDriver
{
    use MapsFieldsFromConfig;

    public function fetch(ImportSource $source): iterable
    {
        $path = $source->config['path'] ?? null;

        if ($path === null || ! is_readable($path)) {
            throw new RuntimeException("CSV import source #{$source->id} has no readable \"path\" in its config.");
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);

        try {
            while (($row = fgetcsv($handle)) !== false) {
                yield array_combine($header, $row);
            }
        } finally {
            fclose($handle);
        }
    }
}
