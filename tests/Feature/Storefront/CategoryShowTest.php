<?php

use App\Livewire\Storefront\CategoryShow;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('category show lists only products in that category', function () {
    $categoryA = Category::factory()->create(['name' => 'Category A']);
    $categoryB = Category::factory()->create(['name' => 'Category B']);

    $productInA = Product::factory()->create(['name' => 'Product In A', 'min_price_paise' => 50000, 'max_price_paise' => 50000]);
    $productInA->categories()->attach($categoryA->id);

    $productInB = Product::factory()->create(['name' => 'Product In B', 'min_price_paise' => 60000, 'max_price_paise' => 60000]);
    $productInB->categories()->attach($categoryB->id);

    Livewire::test(CategoryShow::class, ['category' => $categoryA])
        ->assertOk()
        ->assertSee('Product In A')
        ->assertDontSee('Product In B');
});

test('price filter narrows category results', function () {
    $category = Category::factory()->create();

    $cheap = Product::factory()->create(['name' => 'Cheap Widget', 'min_price_paise' => 10000, 'max_price_paise' => 10000]);
    $cheap->categories()->attach($category->id);

    $expensive = Product::factory()->create(['name' => 'Expensive Widget', 'min_price_paise' => 900000, 'max_price_paise' => 900000]);
    $expensive->categories()->attach($category->id);

    $component = Livewire::test(CategoryShow::class, ['category' => $category])
        ->assertSee('Cheap Widget')
        ->assertSee('Expensive Widget');

    $component
        ->set('maxPrice', '200')
        ->assertSee('Cheap Widget')
        ->assertDontSee('Expensive Widget');
});

test('in stock only filter hides out of stock products', function () {
    $category = Category::factory()->create();

    $inStock = Product::factory()->create(['name' => 'In Stock Product']);
    $inStock->categories()->attach($category->id);
    $inStockVariant = ProductVariant::factory()->create(['product_id' => $inStock->id]);
    InventoryItem::factory()->create(['product_variant_id' => $inStockVariant->id, 'on_hand' => 10, 'reserved' => 0]);

    $outOfStock = Product::factory()->create(['name' => 'Out Of Stock Product']);
    $outOfStock->categories()->attach($category->id);
    $outOfStockVariant = ProductVariant::factory()->create(['product_id' => $outOfStock->id]);
    InventoryItem::factory()->create(['product_variant_id' => $outOfStockVariant->id, 'on_hand' => 5, 'reserved' => 5]);

    Livewire::test(CategoryShow::class, ['category' => $category])
        ->assertSee('In Stock Product')
        ->assertSee('Out Of Stock Product')
        ->set('inStockOnly', true)
        ->assertSee('In Stock Product')
        ->assertDontSee('Out Of Stock Product');
});
