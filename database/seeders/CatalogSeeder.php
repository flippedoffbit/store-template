<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CustomerGroup;
use App\Models\HsnCode;
use App\Models\InventoryItem;
use App\Models\Media;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingClass;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\TaxClass;
use App\Models\TaxZone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    /** @var array<string, TaxClass> */
    private array $taxClasses = [];

    /** @var array<string, HsnCode> */
    private array $hsnCodes = [];

    /** @var array<string, ShippingClass> */
    private array $shippingClasses = [];

    private Attribute $colorAttribute;

    private Attribute $sizeAttribute;

    /** @var array<string, AttributeValue> */
    private array $colorValues = [];

    /** @var array<string, AttributeValue> */
    private array $sizeValues = [];

    /** @var array<int, Category> */
    private array $leafCategories = [];

    /** @var array<int, Brand> */
    private array $brands = [];

    public function run(): void
    {
        $this->seedTax();
        $this->seedShipping();
        $this->seedCustomerGroups();
        $this->seedPaymentGateway();
        $this->seedAttributes();
        $this->seedCategories();
        $this->seedBrands();
        $this->seedProducts();
        $this->seedCoupons();
    }

    private function seedTax(): void
    {
        foreach (['Standard', 'Reduced', 'Zero', 'Exempt'] as $name) {
            $this->taxClasses[$name] = TaxClass::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'is_default' => $name === 'Standard',
            ]);
        }

        foreach ([
            ['name' => 'Maharashtra', 'code' => '27'],
            ['name' => 'Karnataka', 'code' => '29'],
            ['name' => 'Delhi', 'code' => '07'],
            ['name' => 'Tamil Nadu', 'code' => '33'],
            ['name' => 'Uttar Pradesh', 'code' => '09'],
        ] as $zone) {
            TaxZone::create([
                'name' => $zone['name'],
                'state_code' => $zone['code'],
                'state_name' => $zone['name'],
                'is_union_territory' => false,
            ]);
        }

        foreach ([
            'Apparel' => ['code' => '6109', 'rate' => 500],
            'Footwear' => ['code' => '6404', 'rate' => 1200],
            'Electronics' => ['code' => '8517', 'rate' => 1800],
            'Home & Kitchen' => ['code' => '7323', 'rate' => 1200],
            'Books' => ['code' => '4901', 'rate' => 0],
        ] as $label => $data) {
            $this->hsnCodes[$label] = HsnCode::create([
                'code' => $data['code'],
                'description' => $label,
                'gst_rate_bps' => $data['rate'],
            ]);
        }
    }

    private function seedShipping(): void
    {
        foreach (['Standard', 'Fragile', 'Oversized'] as $name) {
            $this->shippingClasses[$name] = ShippingClass::create([
                'name' => $name,
                'slug' => Str::slug($name),
            ]);
        }

        $zone = ShippingZone::create([
            'name' => 'All India',
            'type' => 'delivery',
            'strategy' => 'flat',
            'is_active' => true,
            'free_shipping_threshold_paise' => 200000,
        ]);

        ShippingRate::create([
            'shipping_zone_id' => $zone->id,
            'name' => 'Standard Delivery',
            'rate_paise' => 6900,
        ]);
    }

    private function seedCustomerGroups(): void
    {
        foreach ([
            ['name' => 'Retail', 'default' => true],
            ['name' => 'Wholesale', 'default' => false],
            ['name' => 'VIP', 'default' => false],
        ] as $group) {
            CustomerGroup::create([
                'name' => $group['name'],
                'slug' => Str::slug($group['name']),
                'is_default' => $group['default'],
            ]);
        }
    }

    private function seedPaymentGateway(): void
    {
        PaymentGateway::create([
            'code' => 'fake',
            'driver' => 'fake',
            'display_name' => 'Fake Gateway (dev/testing)',
            'is_enabled' => true,
            'mode' => 'sandbox',
            'supports_webhooks' => false,
            'supports_polling' => true,
        ]);

        PaymentGateway::create([
            'code' => 'cod',
            'driver' => 'cod',
            'display_name' => 'Cash on Delivery',
            'is_enabled' => true,
            'mode' => 'live',
            'supports_webhooks' => false,
            'supports_polling' => false,
        ]);
    }

    private function seedAttributes(): void
    {
        $this->colorAttribute = Attribute::create([
            'name' => 'Color',
            'slug' => 'color',
            'type' => 'color',
            'is_variant_defining' => true,
        ]);

        foreach ([
            'Red' => '#C0392B',
            'Blue' => '#2980B9',
            'Black' => '#1C1C1C',
            'White' => '#F5F5F5',
        ] as $name => $hex) {
            $this->colorValues[$name] = AttributeValue::create([
                'attribute_id' => $this->colorAttribute->id,
                'value' => $name,
                'label' => $name,
                'color_hex' => $hex,
            ]);
        }

        $this->sizeAttribute = Attribute::create([
            'name' => 'Size',
            'slug' => 'size',
            'type' => 'select',
            'is_variant_defining' => true,
        ]);

        foreach (['S', 'M', 'L', 'XL'] as $i => $name) {
            $this->sizeValues[$name] = AttributeValue::create([
                'attribute_id' => $this->sizeAttribute->id,
                'value' => $name,
                'label' => $name,
                'sort_order' => $i,
            ]);
        }
    }

    private function seedCategories(): void
    {
        $tree = [
            'Electronics' => ['Mobiles', 'Laptops'],
            'Fashion' => ["Men's Clothing", "Women's Clothing", 'Footwear'],
            'Home & Kitchen' => ['Cookware', 'Furniture'],
        ];

        foreach ($tree as $parentName => $children) {
            $hsnLabel = $parentName === 'Electronics' ? 'Electronics'
                : ($parentName === 'Home & Kitchen' ? 'Home & Kitchen' : 'Apparel');

            $parent = Category::create([
                'name' => $parentName,
                'slug' => Str::slug($parentName),
                'hsn_code_id' => $this->hsnCodes[$hsnLabel]->id,
                'tax_class_id' => $this->taxClasses['Standard']->id,
                'is_active' => true,
            ]);

            foreach ($children as $i => $childName) {
                $childHsnLabel = $childName === 'Footwear' ? 'Footwear' : $hsnLabel;

                $this->leafCategories[] = Category::create([
                    'parent_id' => $parent->id,
                    'name' => $childName,
                    'slug' => Str::slug($childName),
                    'hsn_code_id' => $this->hsnCodes[$childHsnLabel]->id,
                    'tax_class_id' => $this->taxClasses['Standard']->id,
                    'is_active' => true,
                    'sort_order' => $i,
                ]);
            }
        }

        Category::rebuildTree();
    }

    private function seedBrands(): void
    {
        $this->brands = Brand::factory(6)->create()->all();
    }

    private function seedProducts(): void
    {
        for ($i = 1; $i <= 32; $i++) {
            $category = $this->leafCategories[array_rand($this->leafCategories)];
            $brand = $this->brands[array_rand($this->brands)];
            $isFootwearOrApparel = str_contains($category->name, 'Clothing') || $category->name === 'Footwear';

            $name = $isFootwearOrApparel
                ? $brand->name.' '.fake()->words(2, true).' #'.$i
                : $brand->name.' '.fake()->words(2, true).' #'.$i;

            $product = Product::create([
                'ulid' => (string) Str::ulid(),
                'brand_id' => $brand->id,
                'product_type' => 'variable',
                'name' => Str::title($name),
                'slug' => Str::slug($name),
                'short_description' => fake()->sentence(),
                'description' => fake()->paragraphs(3, true),
                'hsn_code_id' => $category->hsn_code_id,
                'tax_class_id' => $category->tax_class_id,
                'shipping_class_id' => $this->shippingClasses['Standard']->id,
                'is_active' => true,
                'status' => 'published',
                'catalog_visibility' => 'visible',
                'published_at' => now(),
            ]);

            $product->categories()->attach($category->id);

            $product->attributes()->attach($this->colorAttribute->id, [
                'is_variation' => true,
                'is_visible' => true,
                'position' => 0,
            ]);
            $product->attributes()->attach($this->sizeAttribute->id, [
                'is_variation' => true,
                'is_visible' => true,
                'position' => 1,
            ]);

            $colors = $isFootwearOrApparel
                ? fake()->randomElements(array_keys($this->colorValues), 2)
                : fake()->randomElements(array_keys($this->colorValues), 2);
            $sizes = $isFootwearOrApparel
                ? fake()->randomElements(array_keys($this->sizeValues), 2)
                : ['M'];

            $basePrice = fake()->numberBetween(49900, 899900);
            $primaryImage = Media::create([
                'imageable_type' => Product::class,
                'imageable_id' => $product->id,
                'disk' => 'public',
                'path' => "products/product-{$i}.jpg",
                'alt' => $product->name,
                'is_primary' => true,
            ]);

            $variantIndex = 0;

            foreach ($colors as $colorName) {
                $swatchImage = Media::create([
                    'imageable_type' => Product::class,
                    'imageable_id' => $product->id,
                    'disk' => 'public',
                    'path' => "products/product-{$i}-{$colorName}.jpg",
                    'alt' => "{$product->name} in {$colorName}",
                    'is_primary' => false,
                    'sort_order' => $variantIndex + 1,
                ]);

                foreach ($sizes as $sizeName) {
                    $variantIndex++;

                    $variant = ProductVariant::create([
                        'ulid' => (string) Str::ulid(),
                        'product_id' => $product->id,
                        'sku' => strtoupper(Str::slug($brand->name, '')).'-'.$i.'-'.$colorName.'-'.$sizeName,
                        'name' => "{$colorName} / {$sizeName}",
                        'price_paise' => $basePrice,
                        'compare_at_price_paise' => fake()->boolean(30) ? (int) ($basePrice * 1.2) : null,
                        'image_id' => $swatchImage->id,
                        'is_active' => true,
                        'position' => $variantIndex,
                    ]);

                    $variant->attributeValues()->attach($this->colorValues[$colorName]->id, [
                        'attribute_id' => $this->colorAttribute->id,
                    ]);
                    $variant->attributeValues()->attach($this->sizeValues[$sizeName]->id, [
                        'attribute_id' => $this->sizeAttribute->id,
                    ]);

                    InventoryItem::create([
                        'product_variant_id' => $variant->id,
                        'on_hand' => fake()->numberBetween(15, 150),
                        'safety_stock' => 5,
                        'low_stock_threshold' => 10,
                    ]);

                    if ($variantIndex === 1) {
                        $product->forceFill(['default_variant_id' => $variant->id])->save();
                    }
                }
            }

            $prices = $product->variants()->pluck('price_paise');
            $product->forceFill([
                'min_price_paise' => $prices->min(),
                'max_price_paise' => $prices->max(),
            ])->save();

            unset($primaryImage);
        }
    }

    private function seedCoupons(): void
    {
        Coupon::create([
            'code' => 'WELCOME10',
            'name' => '10% off your first order',
            'type' => 'percentage',
            'value' => 1000,
            'applies_to' => 'cart',
            'first_order_only' => true,
            'is_active' => true,
        ]);

        Coupon::create([
            'code' => 'FREESHIP',
            'name' => 'Free shipping over ₹999',
            'type' => 'free_shipping',
            'value' => 0,
            'applies_to' => 'cart',
            'min_cart_subtotal_paise' => 99900,
            'is_active' => true,
        ]);

        Coupon::create([
            'code' => 'FLAT500',
            'name' => '₹500 off orders over ₹2000',
            'type' => 'fixed',
            'value' => 50000,
            'applies_to' => 'cart',
            'min_cart_subtotal_paise' => 200000,
            'is_active' => true,
        ]);
    }
}
