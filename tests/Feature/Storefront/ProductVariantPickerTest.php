<?php

use App\Livewire\Storefront\ProductVariantPicker;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\CartItem;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/**
 * Builds a product with two variant-defining attributes (Color: Red/Blue,
 * Size: S/M) and three variants: Red/S (in stock), Red/M (out of stock —
 * on_hand === reserved), Blue/S (in stock). Deliberately leaves the
 * `product_attribute.options` pivot column unset to mirror the current
 * seeded demo data, exercising the picker's "derive allowed values from
 * variants" fallback.
 */
function makeVariantPickerFixture(): array
{
    $product = Product::factory()->create();

    $color = Attribute::factory()->color()->create();
    $size = Attribute::factory()->size()->create();

    $product->attributes()->attach($color->id, ['is_variation' => true, 'is_visible' => true, 'position' => 0]);
    $product->attributes()->attach($size->id, ['is_variation' => true, 'is_visible' => true, 'position' => 1]);

    $red = AttributeValue::factory()->create(['attribute_id' => $color->id, 'value' => 'Red', 'label' => 'Red', 'color_hex' => '#ff0000']);
    $blue = AttributeValue::factory()->create(['attribute_id' => $color->id, 'value' => 'Blue', 'label' => 'Blue', 'color_hex' => '#0000ff']);
    $s = AttributeValue::factory()->create(['attribute_id' => $size->id, 'value' => 'S', 'label' => 'S']);
    $m = AttributeValue::factory()->create(['attribute_id' => $size->id, 'value' => 'M', 'label' => 'M']);

    $redS = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 100000]);
    $redS->attributeValues()->attach($red->id, ['attribute_id' => $color->id]);
    $redS->attributeValues()->attach($s->id, ['attribute_id' => $size->id]);
    InventoryItem::factory()->create(['product_variant_id' => $redS->id, 'on_hand' => 10, 'reserved' => 0]);

    $redM = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 100000]);
    $redM->attributeValues()->attach($red->id, ['attribute_id' => $color->id]);
    $redM->attributeValues()->attach($m->id, ['attribute_id' => $size->id]);
    InventoryItem::factory()->create(['product_variant_id' => $redM->id, 'on_hand' => 5, 'reserved' => 5]);

    $blueS = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 120000]);
    $blueS->attributeValues()->attach($blue->id, ['attribute_id' => $color->id]);
    $blueS->attributeValues()->attach($s->id, ['attribute_id' => $size->id]);
    InventoryItem::factory()->create(['product_variant_id' => $blueS->id, 'on_hand' => 10, 'reserved' => 0]);

    return compact('product', 'color', 'size', 'red', 'blue', 's', 'm', 'redS', 'redM', 'blueS');
}

test('variant picker resolves the exact variant for a swatch combination', function () {
    ['product' => $product, 'color' => $color, 'size' => $size, 'red' => $red, 's' => $s, 'redS' => $redS] = makeVariantPickerFixture();

    $component = Livewire::test(ProductVariantPicker::class, ['product' => $product])
        ->call('selectOption', $color->id, $red->id)
        ->call('selectOption', $size->id, $s->id);

    $selected = $component->instance()->selectedVariant();

    expect($selected)->not->toBeNull();
    expect($selected['variant_id'])->toBe($redS->id);
    expect($selected['price'])->toBe($redS->price_paise->format());
});

test('variant picker greys out a combination that is out of stock', function () {
    ['product' => $product, 'color' => $color, 'size' => $size, 'red' => $red, 'm' => $m, 'redM' => $redM] = makeVariantPickerFixture();

    $component = Livewire::test(ProductVariantPicker::class, ['product' => $product])
        ->call('selectOption', $color->id, $red->id);

    expect($component->instance()->optionAvailable($size->id, $m->id))->toBe(0);

    $component->call('selectOption', $size->id, $m->id);

    $selected = $component->instance()->selectedVariant();
    expect($selected['variant_id'])->toBe($redM->id);
    expect($selected['available'])->toBe(0);

    $component->assertSee('Sold out');
});

test('adding to cart creates a cart item, and adding again increments its quantity', function () {
    ['product' => $product, 'color' => $color, 'size' => $size, 'red' => $red, 's' => $s, 'redS' => $redS] = makeVariantPickerFixture();

    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test(ProductVariantPicker::class, ['product' => $product])
        ->call('selectOption', $color->id, $red->id)
        ->call('selectOption', $size->id, $s->id)
        ->call('addToCart');

    $cart = $component->instance()->cart();

    $item = CartItem::where('cart_id', $cart->id)->where('product_variant_id', $redS->id)->first();
    expect($item)->not->toBeNull();
    expect($item->quantity)->toBe(1);

    $component->call('addToCart');

    $item->refresh();
    expect($item->quantity)->toBe(2);
    expect(CartItem::where('cart_id', $cart->id)->count())->toBe(1);
});

test('adding an out of stock combination to cart does not create a cart item', function () {
    ['product' => $product, 'color' => $color, 'size' => $size, 'red' => $red, 'm' => $m] = makeVariantPickerFixture();

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(ProductVariantPicker::class, ['product' => $product])
        ->call('selectOption', $color->id, $red->id)
        ->call('selectOption', $size->id, $m->id)
        ->call('addToCart')
        ->assertHasErrors('variant');

    expect(CartItem::count())->toBe(0);
});
