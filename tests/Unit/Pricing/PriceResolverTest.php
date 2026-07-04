<?php

use App\Domain\Pricing\Pricing\PriceResolver;
use App\Models\CustomerGroup;
use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Models\PriceTier;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an active price-list override beats a price-tier and the base price', function () {
    $group = CustomerGroup::factory()->create();
    $variant = ProductVariant::factory()->create(['price_paise' => 10000]);

    $priceList = PriceList::factory()->create(['customer_group_id' => $group->id, 'is_active' => true]);
    PriceListItem::factory()->create([
        'price_list_id' => $priceList->id,
        'product_variant_id' => $variant->id,
        'price_paise' => 7000,
    ]);
    PriceTier::factory()->create([
        'product_variant_id' => $variant->id,
        'customer_group_id' => $group->id,
        'min_quantity' => 1,
        'price_paise' => 8000,
    ]);

    $price = (new PriceResolver)->resolve($variant, 1, $group);

    expect($price->paise())->toBe(7000);
});

test('price tiers pick the highest breakpoint that the quantity qualifies for', function () {
    $group = CustomerGroup::factory()->create();
    $variant = ProductVariant::factory()->create(['price_paise' => 10000]);

    PriceTier::factory()->create(['product_variant_id' => $variant->id, 'customer_group_id' => $group->id, 'min_quantity' => 5, 'price_paise' => 9000]);
    PriceTier::factory()->create(['product_variant_id' => $variant->id, 'customer_group_id' => $group->id, 'min_quantity' => 10, 'price_paise' => 8000]);

    $resolver = new PriceResolver;

    expect($resolver->resolve($variant, 1, $group)->paise())->toBe(10000)
        ->and($resolver->resolve($variant, 7, $group)->paise())->toBe(9000)
        ->and($resolver->resolve($variant, 12, $group)->paise())->toBe(8000);
});

test('falls back to the sale price only while the sale window is active', function () {
    $resolver = new PriceResolver;

    $activeSale = ProductVariant::factory()->create([
        'price_paise' => 10000,
        'sale_price_paise' => 5000,
        'sale_starts_at' => now()->subDay(),
        'sale_ends_at' => now()->addDay(),
    ]);
    $expiredSale = ProductVariant::factory()->create([
        'price_paise' => 10000,
        'sale_price_paise' => 5000,
        'sale_starts_at' => now()->subDays(10),
        'sale_ends_at' => now()->subDay(),
    ]);
    $futureSale = ProductVariant::factory()->create([
        'price_paise' => 10000,
        'sale_price_paise' => 5000,
        'sale_starts_at' => now()->addDay(),
        'sale_ends_at' => now()->addDays(10),
    ]);

    expect($resolver->resolve($activeSale, 1, null)->paise())->toBe(5000)
        ->and($resolver->resolve($expiredSale, 1, null)->paise())->toBe(10000)
        ->and($resolver->resolve($futureSale, 1, null)->paise())->toBe(10000);
});
