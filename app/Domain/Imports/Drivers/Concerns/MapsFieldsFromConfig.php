<?php

namespace App\Domain\Imports\Drivers\Concerns;

use App\Domain\Imports\Contracts\NormalizedRow;
use App\Models\ImportSource;
use Illuminate\Support\Arr;

/**
 * Maps a raw row into the canonical NormalizedRow shape using
 * `$source->config['field_mapping']` (canonical field => source key, dot
 * notation supported via Arr::get), e.g. ['name' => 'title', 'sku' => 'item_id'].
 * A field with no mapping entry falls back to its canonical name as the key.
 */
trait MapsFieldsFromConfig
{
    public function normalize(array $rawRow, ImportSource $source): NormalizedRow
    {
        $price = $this->mappedField($rawRow, $source, 'price');

        return new NormalizedRow(
            name: $this->mappedField($rawRow, $source, 'name'),
            description: $this->mappedField($rawRow, $source, 'description'),
            sku: $this->mappedField($rawRow, $source, 'sku'),
            sourcePrice: $price !== null ? (string) $price : null,
            sourceCurrency: $source->source_currency,
            imageUrls: $this->mappedImageUrls($rawRow, $source),
            attributes: (array) $this->mappedField($rawRow, $source, 'attributes', []),
            sourceUrl: $this->mappedField($rawRow, $source, 'source_url'),
        );
    }

    private function mappedField(array $rawRow, ImportSource $source, string $canonicalField, mixed $default = null): mixed
    {
        $key = $source->config['field_mapping'][$canonicalField] ?? $canonicalField;

        return Arr::get($rawRow, $key, $default);
    }

    private function mappedImageUrls(array $rawRow, ImportSource $source): array
    {
        $value = $this->mappedField($rawRow, $source, 'image_urls', []);

        if (is_string($value)) {
            return array_values(array_filter(array_map('trim', explode(',', $value))));
        }

        return array_values((array) $value);
    }
}
