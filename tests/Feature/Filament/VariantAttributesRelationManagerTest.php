<?php

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function variantProductWithAttributes(): array
{
    $product = Product::factory()->create(['product_type' => 'variable']);

    $size = Attribute::factory()->size()->create();
    $small = AttributeValue::factory()->create(['attribute_id' => $size->id, 'value' => 'S', 'label' => 'Small', 'sort_order' => 1]);
    $large = AttributeValue::factory()->create(['attribute_id' => $size->id, 'value' => 'L', 'label' => 'Large', 'sort_order' => 2]);

    $product->attributes()->attach($size->id, ['is_variation' => true, 'position' => 0]);

    return compact('product', 'size', 'small', 'large');
}

test('creating a variant syncs its attribute combination to the pivot', function () {
    $this->actingAs(User::factory()->create());
    ['product' => $product, 'size' => $size, 'small' => $small] = variantProductWithAttributes();

    Livewire::test(VariantsRelationManager::class, [
        'ownerRecord' => $product,
        'pageClass' => EditProduct::class,
    ])
        ->callTableAction('create', data: [
            'sku' => 'TSHIRT-S',
            'price_paise' => 49900,
            'is_active' => true,
            'position' => 0,
            'attr_'.$size->id => $small->id,
        ])
        ->assertHasNoTableActionErrors();

    $variant = ProductVariant::where('sku', 'TSHIRT-S')->firstOrFail();

    expect($variant->attributeValues)->toHaveCount(1)
        ->and($variant->attributeValues->first()->id)->toBe($small->id)
        ->and((int) $variant->attributeValues->first()->pivot->attribute_id)->toBe($size->id);
});

test('editing a variant hydrates and re-syncs its attribute combination', function () {
    $this->actingAs(User::factory()->create());
    ['product' => $product, 'size' => $size, 'small' => $small, 'large' => $large] = variantProductWithAttributes();

    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'sku' => 'TSHIRT-X']);
    $variant->attributeValues()->sync([$small->id => ['attribute_id' => $size->id]]);

    Livewire::test(VariantsRelationManager::class, [
        'ownerRecord' => $product,
        'pageClass' => EditProduct::class,
    ])
        ->mountTableAction('edit', $variant)
        ->assertTableActionDataSet(['attr_'.$size->id => $small->id])
        ->setTableActionData(['sku' => 'TSHIRT-X', 'price_paise' => 49900, 'is_active' => true, 'position' => 0, 'attr_'.$size->id => $large->id])
        ->callMountedTableAction()
        ->assertHasNoTableActionErrors();

    $variant->refresh()->load('attributeValues');

    expect($variant->attributeValues)->toHaveCount(1)
        ->and($variant->attributeValues->first()->id)->toBe($large->id);
});
