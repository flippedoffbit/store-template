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

test('brand facet filters products and shows counts', function () {
    $category = Category::factory()->create();
    $acme = \App\Models\Brand::factory()->create(['name' => 'Acme', 'slug' => 'acme']);
    $zeta = \App\Models\Brand::factory()->create(['name' => 'Zeta', 'slug' => 'zeta']);

    $acmeProduct = Product::factory()->create(['name' => 'Acme Kettle', 'brand_id' => $acme->id]);
    $acmeProduct->categories()->attach($category->id);
    $zetaProduct = Product::factory()->create(['name' => 'Zeta Kettle', 'brand_id' => $zeta->id]);
    $zetaProduct->categories()->attach($category->id);

    Livewire::test(CategoryShow::class, ['category' => $category])
        ->assertSee('Acme')
        ->assertSee('Zeta')
        ->call('toggleBrand', 'acme')
        ->assertSee('Acme Kettle')
        ->assertDontSee('Zeta Kettle')
        ->call('toggleBrand', 'acme')
        ->assertSee('Zeta Kettle');
});

test('attribute facets OR within an attribute and AND across attributes', function () {
    $category = Category::factory()->create();

    $colour = \App\Models\Attribute::factory()->create(['name' => 'Colour', 'slug' => 'colour', 'product_id' => null]);
    $size = \App\Models\Attribute::factory()->create(['name' => 'Size', 'slug' => 'size', 'product_id' => null]);
    $red = \App\Models\AttributeValue::factory()->create(['attribute_id' => $colour->id, 'value' => 'red', 'label' => 'Red']);
    $blue = \App\Models\AttributeValue::factory()->create(['attribute_id' => $colour->id, 'value' => 'blue', 'label' => 'Blue']);
    $large = \App\Models\AttributeValue::factory()->create(['attribute_id' => $size->id, 'value' => 'l', 'label' => 'Large']);

    $attach = function (string $name, array $valueIds) use ($category): Product {
        $product = Product::factory()->create(['name' => $name]);
        $product->categories()->attach($category->id);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        foreach ($valueIds as $valueId) {
            $variant->attributeValues()->attach($valueId, ['attribute_id' => \App\Models\AttributeValue::find($valueId)->attribute_id]);
        }

        return $product;
    };

    $attach('Red Large Tee', [$red->id, $large->id]);
    $attach('Blue Small Tee', [$blue->id]);
    $attach('Plain Tee', []);

    $test = Livewire::test(CategoryShow::class, ['category' => $category])
        ->assertSee('Colour')
        ->assertSee('Size');

    // Red only.
    $test->call('toggleValue', $red->id)
        ->assertSee('Red Large Tee')
        ->assertDontSee('Blue Small Tee')
        ->assertDontSee('Plain Tee');

    // Red OR Blue (same attribute widens).
    $test->call('toggleValue', $blue->id)
        ->assertSee('Red Large Tee')
        ->assertSee('Blue Small Tee');

    // (Red OR Blue) AND Large (other attribute narrows).
    $test->call('toggleValue', $large->id)
        ->assertSee('Red Large Tee')
        ->assertDontSee('Blue Small Tee');
});

test('clear filters resets everything', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['name' => 'Lonely Product', 'min_price_paise' => 10000, 'max_price_paise' => 10000]);
    $product->categories()->attach($category->id);

    Livewire::test(CategoryShow::class, ['category' => $category])
        ->set('minPrice', '5000')
        ->assertDontSee('Lonely Product')
        ->call('clearFilters')
        ->assertSee('Lonely Product')
        ->assertSet('minPrice', null);
});

test('sorting by price reorders products', function () {
    $category = Category::factory()->create();
    foreach ([['Pricey Item', 90000], ['Bargain Item', 10000]] as [$name, $paise]) {
        $p = Product::factory()->create(['name' => $name, 'min_price_paise' => $paise, 'max_price_paise' => $paise]);
        $p->categories()->attach($category->id);
    }

    Livewire::test(CategoryShow::class, ['category' => $category])
        ->set('sort', 'price_asc')
        ->assertSeeInOrder(['Bargain Item', 'Pricey Item'])
        ->set('sort', 'price_desc')
        ->assertSeeInOrder(['Pricey Item', 'Bargain Item']);
});
