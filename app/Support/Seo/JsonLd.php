<?php

namespace App\Support\Seo;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

/**
 * Static builders for schema.org JSON-LD blocks, rendered by the storefront
 * layout's `$jsonLd` slot (see resources/themes/default/views/layouts/app.blade.php).
 */
class JsonLd
{
    public static function product(Product $product): array
    {
        $primary = $product->media->firstWhere('is_primary', true) ?? $product->media->first();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $product->short_description ?? strip_tags((string) $product->description),
            'sku' => $product->sku,
            'image' => $primary ? Storage::disk($primary->disk)->url($primary->path) : null,
            'offers' => [
                '@type' => 'Offer',
                'priceCurrency' => 'INR',
                'price' => $product->min_price_paise?->toRupeesString(),
                'availability' => 'https://schema.org/InStock',
                'url' => route('product.show', $product),
            ],
        ];
    }

    public static function organization(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => config('app.name'),
            'url' => url('/'),
        ];
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     */
    public static function breadcrumbList(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn (array $item, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ])->all(),
        ];
    }
}
