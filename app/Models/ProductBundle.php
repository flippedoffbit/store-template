<?php

namespace App\Models;

use App\Enums\BundlePriceMode;
use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBundle extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price_mode' => BundlePriceMode::class,
            'is_optional' => 'boolean',
            'override_price_paise' => MoneyCast::class,
        ];
    }

    public function bundleProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'bundle_product_id');
    }

    public function itemProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'item_product_id');
    }

    public function itemVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'item_variant_id');
    }
}
