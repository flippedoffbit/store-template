<?php

namespace App\Domain\Imports\Drivers;

use App\Domain\Imports\Contracts\ProductImportSourceDriver;
use App\Domain\Imports\Drivers\Concerns\MapsFieldsFromConfig;
use App\Models\ImportSource;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class JsonImportDriver implements ProductImportSourceDriver
{
    use MapsFieldsFromConfig;

    public function fetch(ImportSource $source): iterable
    {
        $rows = isset($source->config['path'])
            ? $this->readFile($source->config['path'])
            : $this->fetchEndpoint($source);

        foreach ($rows as $row) {
            yield (array) $row;
        }
    }

    private function readFile(string $path): array
    {
        if (! is_readable($path)) {
            throw new RuntimeException("JSON import source has no readable \"path\": {$path}");
        }

        return json_decode(file_get_contents($path), true) ?? [];
    }

    private function fetchEndpoint(ImportSource $source): array
    {
        $endpoint = $source->config['endpoint'] ?? null;

        if ($endpoint === null) {
            throw new RuntimeException("JSON import source #{$source->id} has no \"endpoint\" or \"path\" in its config.");
        }

        $request = Http::timeout(10);

        if ($token = $source->config['auth']['bearer_token'] ?? null) {
            $request = $request->withToken($token);
        }

        foreach ($source->config['auth']['headers'] ?? [] as $header => $value) {
            $request = $request->withHeaders([$header => $value]);
        }

        return $request->get($endpoint)->throw()->json() ?? [];
    }
}
