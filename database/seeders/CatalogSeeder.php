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

/**
 * Curated demo catalog for a clothing & lifestyle store. Deliberately
 * faker-free so it produces the same tasteful storefront every time and can run
 * in a production (--no-dev) image. Images are referenced by convention
 * (products/product-{i}.jpg, categories/category-{id}.jpg, brands/brand-{id}.jpg)
 * so the deploy tooling can drop matching placeholder photos into the public disk.
 */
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

    /** @var array<string, Category> leaf categories keyed by name */
    private array $leafCategories = [];

    /** @var array<string, Brand> keyed by name */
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
            'Accessories' => ['code' => '4202', 'rate' => 1800],
            'Home & Living' => ['code' => '9404', 'rate' => 1200],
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
            'free_shipping_threshold_paise' => 300000,
        ]);

        ShippingRate::create([
            'shipping_zone_id' => $zone->id,
            'name' => 'Standard Delivery',
            'rate_paise' => 7900,
        ]);
    }

    private function seedCustomerGroups(): void
    {
        foreach ([
            ['name' => 'Retail', 'default' => true],
            ['name' => 'Members', 'default' => false],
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
            'display_name' => 'Card / UPI (sandbox)',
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
            'name' => 'Colour',
            'slug' => 'colour',
            'type' => 'color',
            'is_variant_defining' => true,
        ]);

        foreach ([
            'Black' => '#1C1C1C',
            'White' => '#F5F5F5',
            'Sand' => '#D8C3A5',
            'Olive' => '#5B6236',
            'Navy' => '#22314E',
            'Charcoal' => '#3A3A3A',
            'Rust' => '#9C4722',
            'Sage' => '#9CAF88',
            'Tan' => '#B08D57',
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

        foreach (['XS', 'S', 'M', 'L', 'XL', 'UK 7', 'UK 8', 'UK 9', 'UK 10', 'One Size'] as $i => $name) {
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
        // parent => [hsn, children[]]
        $tree = [
            'Women' => ['Apparel', ['Dresses', 'Tops & Tees', 'Knitwear', 'Denim']],
            'Men' => ['Apparel', ['Shirts', 'T-Shirts', 'Trousers', 'Outerwear']],
            'Footwear' => ['Footwear', ['Sneakers', 'Boots', 'Sandals']],
            'Accessories' => ['Accessories', ['Bags', 'Belts & Wallets', 'Eyewear']],
            'Home & Living' => ['Home & Living', ['Candles', 'Throws & Blankets', 'Ceramics']],
        ];

        $sort = 0;

        foreach ($tree as $parentName => [$hsnLabel, $children]) {
            $parent = Category::create([
                'name' => $parentName,
                'slug' => Str::slug($parentName),
                'hsn_code_id' => $this->hsnCodes[$hsnLabel]->id,
                'tax_class_id' => $this->taxClasses['Standard']->id,
                'is_active' => true,
                'sort_order' => $sort++,
            ]);
            $parent->update(['image_path' => "categories/category-{$parent->id}.jpg"]);

            foreach ($children as $i => $childName) {
                $child = Category::create([
                    'parent_id' => $parent->id,
                    'name' => $childName,
                    'slug' => Str::slug($childName),
                    'hsn_code_id' => $this->hsnCodes[$hsnLabel]->id,
                    'tax_class_id' => $this->taxClasses['Standard']->id,
                    'is_active' => true,
                    'sort_order' => $i,
                ]);
                $child->update(['image_path' => "categories/category-{$child->id}.jpg"]);
                $this->leafCategories[$childName] = $child;
            }
        }

        Category::rebuildTree();
    }

    private function seedBrands(): void
    {
        foreach ([
            'Loom & Co.' => 'Considered essentials, made to last.',
            'Northbound' => 'Rugged staples for every day.',
            'Meridian' => 'Modern tailoring, honest fabrics.',
            'Palette Studio' => 'Colour-led basics and easy layers.',
            'Terra' => 'Natural materials, quiet design.',
            'Ivywood' => 'Heritage knitwear and outerwear.',
            'Fjord' => 'Cold-weather comfort, refined.',
            'Saborit' => 'Footwear built for the long walk.',
        ] as $i => $pair) {
            [$name, $tagline] = [$i, $pair];
            $brand = Brand::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => $tagline,
                'is_active' => true,
                'sort_order' => count($this->brands),
            ]);
            $brand->update(['logo_path' => "brands/brand-{$brand->id}.jpg"]);
            $this->brands[$name] = $brand;
        }
    }

    /**
     * @return array<int, array{cat: string, brand: string, name: string, tagline: string, price: int, kind: string, featured?: bool}>
     */
    private function catalog(): array
    {
        // price is in rupees; kind drives colour/size selection.
        return [
            ['cat' => 'Dresses', 'brand' => 'Loom & Co.', 'name' => 'Linen Wrap Midi Dress', 'tagline' => 'Breezy wrap silhouette in washed linen.', 'price' => 4999, 'kind' => 'apparel', 'featured' => true],
            ['cat' => 'Dresses', 'brand' => 'Meridian', 'name' => 'Tiered Cotton Sundress', 'tagline' => 'Lightweight tiers for warm days.', 'price' => 3499, 'kind' => 'apparel'],
            ['cat' => 'Tops & Tees', 'brand' => 'Palette Studio', 'name' => 'Relaxed Boxy Tee', 'tagline' => 'An easy, everyday boxy fit.', 'price' => 1299, 'kind' => 'apparel'],
            ['cat' => 'Tops & Tees', 'brand' => 'Terra', 'name' => 'Ribbed Scoop-Neck Top', 'tagline' => 'Soft rib that layers beautifully.', 'price' => 1699, 'kind' => 'apparel', 'featured' => true],
            ['cat' => 'Knitwear', 'brand' => 'Ivywood', 'name' => 'Merino Crewneck Sweater', 'tagline' => 'Fine-gauge merino, warm not bulky.', 'price' => 5499, 'kind' => 'apparel'],
            ['cat' => 'Knitwear', 'brand' => 'Fjord', 'name' => 'Chunky Cable Cardigan', 'tagline' => 'Hand-framed cables, cosy weight.', 'price' => 6299, 'kind' => 'apparel'],
            ['cat' => 'Denim', 'brand' => 'Northbound', 'name' => 'High-Rise Straight Jeans', 'tagline' => 'Rigid denim with a clean line.', 'price' => 3999, 'kind' => 'apparel'],
            ['cat' => 'Denim', 'brand' => 'Loom & Co.', 'name' => 'Cropped Denim Jacket', 'tagline' => 'A trucker jacket, slightly cropped.', 'price' => 4499, 'kind' => 'apparel', 'featured' => true],

            ['cat' => 'Shirts', 'brand' => 'Meridian', 'name' => 'Oxford Button-Down Shirt', 'tagline' => 'The everyday oxford, done right.', 'price' => 2799, 'kind' => 'apparel', 'featured' => true],
            ['cat' => 'Shirts', 'brand' => 'Loom & Co.', 'name' => 'Linen Camp-Collar Shirt', 'tagline' => 'Open collar, breathable linen.', 'price' => 3299, 'kind' => 'apparel'],
            ['cat' => 'T-Shirts', 'brand' => 'Palette Studio', 'name' => 'Heavyweight Cotton Tee', 'tagline' => 'Structured 240gsm cotton.', 'price' => 1499, 'kind' => 'apparel'],
            ['cat' => 'T-Shirts', 'brand' => 'Terra', 'name' => 'Garment-Dyed Pocket Tee', 'tagline' => 'Lived-in colour from day one.', 'price' => 1799, 'kind' => 'apparel'],
            ['cat' => 'Trousers', 'brand' => 'Northbound', 'name' => 'Tapered Chino Trousers', 'tagline' => 'Stretch cotton twill, tapered leg.', 'price' => 3499, 'kind' => 'apparel'],
            ['cat' => 'Trousers', 'brand' => 'Fjord', 'name' => 'Pleated Wool Trousers', 'tagline' => 'Single-pleat, soft drape.', 'price' => 5999, 'kind' => 'apparel'],
            ['cat' => 'Outerwear', 'brand' => 'Ivywood', 'name' => 'Quilted Field Jacket', 'tagline' => 'Diamond-quilted, corduroy collar.', 'price' => 7999, 'kind' => 'apparel', 'featured' => true],
            ['cat' => 'Outerwear', 'brand' => 'Saborit', 'name' => 'Water-Repellent Anorak', 'tagline' => 'Packable shell for grey days.', 'price' => 6499, 'kind' => 'apparel'],

            ['cat' => 'Sneakers', 'brand' => 'Saborit', 'name' => 'Canvas Low-Top Sneakers', 'tagline' => 'A clean canvas everyday shoe.', 'price' => 3999, 'kind' => 'footwear', 'featured' => true],
            ['cat' => 'Sneakers', 'brand' => 'Northbound', 'name' => 'Retro Runner Sneakers', 'tagline' => 'Suede and mesh, vintage lines.', 'price' => 5499, 'kind' => 'footwear'],
            ['cat' => 'Boots', 'brand' => 'Terra', 'name' => 'Suede Chelsea Boots', 'tagline' => 'Elastic-gore, crepe sole.', 'price' => 6999, 'kind' => 'footwear'],
            ['cat' => 'Sandals', 'brand' => 'Meridian', 'name' => 'Leather Slide Sandals', 'tagline' => 'Moulded footbed, full-grain strap.', 'price' => 2499, 'kind' => 'footwear'],

            ['cat' => 'Bags', 'brand' => 'Loom & Co.', 'name' => 'Full-Grain Leather Tote', 'tagline' => 'Roomy, structured, ages well.', 'price' => 6999, 'kind' => 'onesize', 'featured' => true],
            ['cat' => 'Bags', 'brand' => 'Fjord', 'name' => 'Canvas Weekender Bag', 'tagline' => 'Two nights away, one bag.', 'price' => 4999, 'kind' => 'onesize'],
            ['cat' => 'Belts & Wallets', 'brand' => 'Terra', 'name' => 'Bifold Leather Wallet', 'tagline' => 'Vegetable-tanned, slim profile.', 'price' => 1999, 'kind' => 'onesize'],
            ['cat' => 'Belts & Wallets', 'brand' => 'Meridian', 'name' => 'Woven Leather Belt', 'tagline' => 'Adjustable, no holes needed.', 'price' => 1499, 'kind' => 'onesize'],
            ['cat' => 'Eyewear', 'brand' => 'Palette Studio', 'name' => 'Acetate Round Sunglasses', 'tagline' => 'UV400 lenses, keyhole bridge.', 'price' => 2299, 'kind' => 'onesize', 'featured' => true],

            ['cat' => 'Candles', 'brand' => 'Ivywood', 'name' => 'Soy Candle — Cedar & Sage', 'tagline' => 'Woody, herbal, 45-hour burn.', 'price' => 1299, 'kind' => 'onesize', 'featured' => true],
            ['cat' => 'Candles', 'brand' => 'Terra', 'name' => 'Soy Candle — Fig & Amber', 'tagline' => 'Warm and a little sweet.', 'price' => 1299, 'kind' => 'onesize'],
            ['cat' => 'Throws & Blankets', 'brand' => 'Fjord', 'name' => 'Chunky Knit Throw', 'tagline' => 'Oversized, wool-blend comfort.', 'price' => 3999, 'kind' => 'onesize'],
            ['cat' => 'Ceramics', 'brand' => 'Loom & Co.', 'name' => 'Stoneware Mug Set (4)', 'tagline' => 'Reactive glaze, no two alike.', 'price' => 1899, 'kind' => 'onesize'],
            ['cat' => 'Ceramics', 'brand' => 'Meridian', 'name' => 'Speckled Dinner Plates (2)', 'tagline' => 'Everyday stoneware, speckled finish.', 'price' => 1599, 'kind' => 'onesize'],
        ];
    }

    private function seedProducts(): void
    {
        $palettes = [
            'apparel' => [['Black', 'Sand', 'Olive'], ['White', 'Navy', 'Charcoal'], ['Sage', 'Rust', 'Black']],
            'footwear' => [['White', 'Black'], ['Sand', 'Olive']],
            'onesize' => [['Tan'], ['Black'], ['Sage'], ['Navy']],
        ];
        $sizesFor = [
            'apparel' => ['S', 'M', 'L', 'XL'],
            'footwear' => ['UK 7', 'UK 8', 'UK 9', 'UK 10'],
            'onesize' => ['One Size'],
        ];

        $i = 0;

        foreach ($this->catalog() as $item) {
            $i++;
            $category = $this->leafCategories[$item['cat']];
            $brand = $this->brands[$item['brand']];
            $kind = $item['kind'];

            $colors = $palettes[$kind][($i - 1) % count($palettes[$kind])];
            $sizes = $sizesFor[$kind];
            $basePaise = $item['price'] * 100;

            $product = Product::create([
                'ulid' => (string) Str::ulid(),
                'brand_id' => $brand->id,
                'product_type' => 'variable',
                'name' => $item['name'],
                'slug' => Str::slug($item['name']),
                'short_description' => $item['tagline'],
                'description' => $this->describe($item, $brand->name),
                'hsn_code_id' => $category->hsn_code_id,
                'tax_class_id' => $category->tax_class_id,
                'shipping_class_id' => $this->shippingClasses['Standard']->id,
                'is_active' => true,
                'is_featured' => $item['featured'] ?? false,
                'status' => 'published',
                'catalog_visibility' => 'visible',
                'published_at' => now(),
                'meta_title' => $item['name'].' — '.$brand->name,
                'meta_description' => $item['tagline'],
            ]);

            $product->categories()->attach($category->id);

            $product->attributes()->attach($this->colorAttribute->id, ['is_variation' => true, 'is_visible' => true, 'position' => 0]);
            $product->attributes()->attach($this->sizeAttribute->id, ['is_variation' => true, 'is_visible' => true, 'position' => 1]);

            Media::create([
                'imageable_type' => Product::class,
                'imageable_id' => $product->id,
                'disk' => 'public',
                'path' => "products/product-{$i}.jpg",
                'alt' => $product->name,
                'is_primary' => true,
            ]);

            $variantIndex = 0;
            // ~1 in 4 products is "on sale" (a compare-at price above the sell price).
            $onSale = ($i % 4) === 0;

            foreach ($colors as $colorName) {
                $swatch = Media::create([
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
                        'sku' => strtoupper(Str::slug($brand->name, '')).'-'.$i.'-'.strtoupper(substr($colorName, 0, 2)).'-'.Str::slug($sizeName),
                        'name' => "{$colorName} / {$sizeName}",
                        'price_paise' => $basePaise,
                        'compare_at_price_paise' => $onSale ? (int) round($basePaise * 1.25 / 100) * 100 : null,
                        'image_id' => $swatch->id,
                        'is_active' => true,
                        'position' => $variantIndex,
                    ]);

                    $variant->attributeValues()->attach($this->colorValues[$colorName]->id, ['attribute_id' => $this->colorAttribute->id]);
                    $variant->attributeValues()->attach($this->sizeValues[$sizeName]->id, ['attribute_id' => $this->sizeAttribute->id]);

                    InventoryItem::create([
                        'product_variant_id' => $variant->id,
                        'on_hand' => 20 + (($variantIndex * 7) % 120),
                        'safety_stock' => 5,
                        'low_stock_threshold' => 10,
                    ]);

                    if ($variantIndex === 1) {
                        $product->forceFill(['default_variant_id' => $variant->id])->save();
                    }
                }
            }

            $prices = $product->variants()->pluck('price_paise');
            $product->forceFill(['min_price_paise' => $prices->min(), 'max_price_paise' => $prices->max()])->save();
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function describe(array $item, string $brand): string
    {
        return "{$item['name']} by {$brand}. {$item['tagline']} Cut for an easy, considered fit and finished with "
            .'durable materials, it is made to be worn on repeat and to only get better with time. '
            .'Free delivery on orders over ₹3,000 and easy 30-day returns.';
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
            'name' => 'Free shipping over ₹1,499',
            'type' => 'free_shipping',
            'value' => 0,
            'applies_to' => 'cart',
            'min_cart_subtotal_paise' => 149900,
            'is_active' => true,
        ]);

        Coupon::create([
            'code' => 'STYLE500',
            'name' => '₹500 off orders over ₹4,000',
            'type' => 'fixed',
            'value' => 50000,
            'applies_to' => 'cart',
            'min_cart_subtotal_paise' => 400000,
            'is_active' => true,
        ]);
    }
}
