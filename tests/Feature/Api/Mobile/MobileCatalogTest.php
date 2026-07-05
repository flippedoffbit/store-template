<?php

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the product list returns only published, active products', function () {
    Product::factory()->create(['is_active' => true, 'status' => ProductStatus::Published]);
    Product::factory()->create(['is_active' => false, 'status' => ProductStatus::Published]);
    Product::factory()->create(['is_active' => true, 'status' => ProductStatus::Draft]);

    $response = $this->getJson('/api/mobile/v1/products')->assertOk();

    expect($response->json('data'))->toHaveCount(1);
});

test('a published product detail includes the variant picker and reviews summary', function () {
    $product = Product::factory()->create(['is_active' => true, 'status' => ProductStatus::Published]);
    ProductVariant::factory()->create(['product_id' => $product->id]);

    $this->getJson('/api/mobile/v1/products/'.$product->slug)
        ->assertOk()
        ->assertJsonPath('data.slug', $product->slug)
        ->assertJsonStructure(['data', 'variant_picker', 'reviews_summary', 'related_products']);
});

test('an unpublished product detail 404s', function () {
    $product = Product::factory()->create(['is_active' => true, 'status' => ProductStatus::Draft]);

    $this->getJson('/api/mobile/v1/products/'.$product->slug)->assertNotFound();
});

test('a category shows its products', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['is_active' => true, 'status' => ProductStatus::Published]);
    $category->products()->attach($product->id);

    $this->getJson('/api/mobile/v1/categories/'.$category->slug)
        ->assertOk()
        ->assertJsonPath('category.slug', $category->slug)
        ->assertJsonPath('data.0.slug', $product->slug);
});

test('search returns matching published products', function () {
    Product::factory()->create(['name' => 'Blue Widget', 'is_active' => true, 'status' => ProductStatus::Published]);
    Product::factory()->create(['name' => 'Red Gadget', 'is_active' => true, 'status' => ProductStatus::Published]);

    $response = $this->getJson('/api/mobile/v1/search?q=Widget')->assertOk();

    expect(collect($response->json('data'))->pluck('name'))->toContain('Blue Widget');
});

test('the categories index and home feed load', function () {
    Category::factory()->create(['is_active' => true, 'parent_id' => null]);

    $this->getJson('/api/mobile/v1/categories')->assertOk();
    $this->getJson('/api/mobile/v1/home')->assertOk();
    $this->getJson('/api/mobile/v1/currencies')->assertOk();
});
