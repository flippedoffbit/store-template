<?php

namespace App\Models;

use App\Enums\CatalogVisibility;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, HasUlids, SoftDeletes;

    protected $guarded = [];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'product_type' => ProductType::class,
            'status' => ProductStatus::class,
            'catalog_visibility' => CatalogVisibility::class,
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_virtual' => 'boolean',
            'is_downloadable' => 'boolean',
            'is_sold_individually' => 'boolean',
            'is_gift_card' => 'boolean',
            'min_price_paise' => MoneyCast::class,
            'max_price_paise' => MoneyCast::class,
            'rating_avg' => 'decimal:2',
            'published_at' => 'datetime',
            'search_synonyms' => 'array',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function hsnCode(): BelongsTo
    {
        return $this->belongsTo(HsnCode::class);
    }

    public function taxClass(): BelongsTo
    {
        return $this->belongsTo(TaxClass::class);
    }

    public function shippingClass(): BelongsTo
    {
        return $this->belongsTo(ShippingClass::class);
    }

    public function defaultVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'default_variant_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_category');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(Attribute::class, 'product_attribute')
            ->withPivot(['is_variation', 'is_visible', 'position', 'options'])
            ->withTimestamps();
    }

    public function localAttributes(): HasMany
    {
        return $this->hasMany(Attribute::class);
    }

    public function tabs(): HasMany
    {
        return $this->hasMany(ProductTab::class);
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'imageable');
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_relations', 'product_id', 'related_product_id')
            ->withPivot(['type', 'sort_order']);
    }

    public function groupedItems(): HasMany
    {
        return $this->hasMany(GroupedProductItem::class, 'parent_product_id');
    }

    public function bundleItems(): HasMany
    {
        return $this->hasMany(ProductBundle::class, 'bundle_product_id');
    }

    public function downloadableFiles(): HasMany
    {
        return $this->hasMany(DownloadableFile::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ProductQuestion::class);
    }
}
