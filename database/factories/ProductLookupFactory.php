<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductLookup;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductLookup>
 */
class ProductLookupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_item_id' => OrderItem::factory(),
            'product_id' => Product::factory(),
            'variant_id' => ProductVariant::factory(),
            'date' => today(),
            'quantity' => 1,
            'net_revenue_paise' => 50000,
        ];
    }
}
