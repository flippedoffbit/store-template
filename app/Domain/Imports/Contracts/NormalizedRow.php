<?php

namespace App\Domain\Imports\Contracts;

/**
 * A driver-agnostic canonical shape for one import row, before pricing or
 * duplicate detection runs. Round-trips through the `import_staging.normalized`
 * json column via toArray()/fromArray() so an admin's edit (updateNormalized)
 * can rehydrate it later.
 */
final readonly class NormalizedRow
{
    public function __construct(
        public ?string $name,
        public ?string $description,
        public ?string $sku,
        public ?string $sourcePrice,
        public string $sourceCurrency,
        public array $imageUrls = [],
        public array $attributes = [],
        public ?string $sourceUrl = null,
    ) {}

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'sku' => $this->sku,
            'source_price' => $this->sourcePrice,
            'source_currency' => $this->sourceCurrency,
            'image_urls' => $this->imageUrls,
            'attributes' => $this->attributes,
            'source_url' => $this->sourceUrl,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            description: $data['description'] ?? null,
            sku: $data['sku'] ?? null,
            sourcePrice: $data['source_price'] ?? null,
            sourceCurrency: $data['source_currency'] ?? 'USD',
            imageUrls: $data['image_urls'] ?? [],
            attributes: $data['attributes'] ?? [],
            sourceUrl: $data['source_url'] ?? null,
        );
    }
}
