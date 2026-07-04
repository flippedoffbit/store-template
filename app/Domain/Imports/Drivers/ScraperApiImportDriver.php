<?php

namespace App\Domain\Imports\Drivers;

use App\Domain\Imports\Contracts\ProductImportSourceDriver;
use App\Domain\Imports\Drivers\Concerns\MapsFieldsFromConfig;
use App\Models\ImportSource;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ScraperApiImportDriver implements ProductImportSourceDriver
{
    use MapsFieldsFromConfig;

    public function fetch(ImportSource $source): iterable
    {
        $endpoint = $source->config['scraper_endpoint'] ?? null;

        if ($endpoint === null) {
            throw new RuntimeException("Scraper API import source #{$source->id} has no \"scraper_endpoint\" in its config.");
        }

        $request = Http::timeout(15);

        if ($token = $source->config['auth']['bearer_token'] ?? null) {
            $request = $request->withToken($token);
        }

        $rows = $request->get($endpoint, $source->config['query'] ?? [])->throw()->json() ?? [];

        foreach ($rows as $row) {
            yield (array) $row;
        }
    }
}
