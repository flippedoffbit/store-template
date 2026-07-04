<?php

use App\Domain\Imports\Drivers\CsvImportDriver;
use App\Domain\Imports\Drivers\ImportSourceDriverRegistry;
use App\Domain\Imports\Drivers\JsonImportDriver;
use App\Domain\Imports\Drivers\ScraperApiImportDriver;
use App\Models\ImportSource;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('resolves the correct driver class for each known driver key', function (string $driverKey, string $expectedClass) {
    $source = ImportSource::factory()->make(['driver' => $driverKey]);

    expect((new ImportSourceDriverRegistry)->driverFor($source))->toBeInstanceOf($expectedClass);
})->with([
    ['csv', CsvImportDriver::class],
    ['json', JsonImportDriver::class],
    ['scraper_api', ScraperApiImportDriver::class],
]);
