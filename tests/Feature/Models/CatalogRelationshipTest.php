<?php

use App\Enums\AttributeType;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('product belongs to a brand', function () {
    $brand = Brand::factory()->create();
    $product = Product::factory()->create(['brand_id' => $brand->id]);

    expect($product->brand)->toBeInstanceOf(Brand::class)
        ->and($product->brand->is($brand))->toBeTrue()
        ->and($brand->products->first()->is($product))->toBeTrue();
});

test('product belongs to many categories through product_category', function () {
    $product = Product::factory()->create();
    $categories = Category::factory(2)->create();

    $product->categories()->attach($categories->pluck('id'));

    expect($product->fresh()->categories)->toHaveCount(2)
        ->and($categories->first()->fresh()->products->first()->is($product))->toBeTrue();
});

test('category self-referential parent/children relation', function () {
    $parent = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);

    expect($child->parent->is($parent))->toBeTrue()
        ->and($parent->children->first()->is($child))->toBeTrue();
});

test('category rebuildTree assigns correct nested-set bounds', function () {
    $root = Category::factory()->create();
    $childA = Category::factory()->create(['parent_id' => $root->id, 'sort_order' => 0]);
    $childB = Category::factory()->create(['parent_id' => $root->id, 'sort_order' => 1]);

    Category::rebuildTree();

    $root->refresh();
    $childA->refresh();
    $childB->refresh();

    expect($root->_lft)->toBe(1)
        ->and($childA->_lft)->toBeGreaterThan($root->_lft)
        ->and($childA->_rgt)->toBeLessThan($root->_rgt)
        ->and($childB->_lft)->toBeGreaterThan($childA->_rgt)
        ->and($root->depth)->toBe(0)
        ->and($childA->depth)->toBe(1);
});

test('product has many variants and a variant belongs to its product', function () {
    $product = Product::factory()->create();
    $variants = ProductVariant::factory(3)->create(['product_id' => $product->id]);

    expect($product->fresh()->variants)->toHaveCount(3)
        ->and($variants->first()->product->is($product))->toBeTrue();
});

test('attribute has variant-defining type cast and values relation', function () {
    $attribute = Attribute::factory()->color()->create();
    $value = AttributeValue::factory()->create(['attribute_id' => $attribute->id, 'value' => 'Red', 'color_hex' => '#FF0000']);

    expect($attribute->type)->toBe(AttributeType::Color)
        ->and($attribute->values->first()->is($value))->toBeTrue()
        ->and($value->attribute->is($attribute))->toBeTrue();
});

test('variant attribute values pivot resolves the exact combination', function () {
    $product = Product::factory()->create();
    $color = Attribute::factory()->color()->create();
    $red = AttributeValue::factory()->create(['attribute_id' => $color->id, 'value' => 'Red']);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

    $variant->attributeValues()->attach($red->id, ['attribute_id' => $color->id]);

    expect($variant->fresh()->attributeValues->first()->is($red))->toBeTrue()
        ->and($variant->fresh()->attributeValues->first()->pivot->attribute_id)->toBe($color->id);
});

test('variant has one inventory item and available() nets reserved stock', function () {
    $variant = ProductVariant::factory()->create();
    $inventory = InventoryItem::factory()->create([
        'product_variant_id' => $variant->id,
        'on_hand' => 50,
        'reserved' => 12,
    ]);

    expect($variant->fresh()->inventoryItem->is($inventory))->toBeTrue()
        ->and($variant->fresh()->available())->toBe(38);
});

test('variant image belongs to a media record', function () {
    $product = Product::factory()->create();
    $media = Media::factory()->create(['imageable_type' => Product::class, 'imageable_id' => $product->id]);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'image_id' => $media->id]);

    expect($variant->fresh()->image->is($media))->toBeTrue();
});

test('product media is polymorphic', function () {
    $product = Product::factory()->create();
    Media::factory(2)->create(['imageable_type' => Product::class, 'imageable_id' => $product->id]);

    expect($product->fresh()->media)->toHaveCount(2)
        ->and($product->media->first()->imageable->is($product))->toBeTrue();
});
