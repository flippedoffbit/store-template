<?php

use App\Models\HsnCode;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\ShippingZonePincode;
use App\Models\TaxClass;
use App\Models\TaxZone;
use Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

/*
| Shared mobile-API test fixtures (used across tests/Feature/Api/Mobile).
*/
if (! function_exists('mobilePurchasableVariant')) {
    function mobilePurchasableVariant(): ProductVariant
    {
        TaxZone::factory()->create(['state_code' => '27']);
        $taxClass = TaxClass::factory()->create(['name' => 'Standard', 'slug' => 'standard']);
        $hsn = HsnCode::factory()->create(['gst_rate_bps' => 1800]);
        $product = Product::factory()->create(['hsn_code_id' => $hsn->id, 'tax_class_id' => $taxClass->id]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => 100000]);
        InventoryItem::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);

        $zone = ShippingZone::factory()->create(['strategy' => 'flat']);
        ShippingZonePincode::factory()->create(['shipping_zone_id' => $zone->id, 'pincode_start' => '400000', 'pincode_end' => '400999']);
        ShippingRate::factory()->create(['shipping_zone_id' => $zone->id, 'rate_paise' => 5000]);

        return $variant;
    }
}

if (! function_exists('mobileAddressPayload')) {
    function mobileAddressPayload(): array
    {
        return ['name' => 'Jane Doe', 'line1' => '1 MG Road', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'state_code' => '27', 'pincode' => '400001'];
    }
}
