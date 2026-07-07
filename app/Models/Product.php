<?php

namespace App\Models;

use App\Enums\CatalogVisibility;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Product extends Model
{
    use HasFactory, HasUlids, LogsActivity, Searchable, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnlyDirty();
    }

    /**
     * Keys here must be literal `products` table columns: the configured
     * `database` Scout driver (see BUILD_PLAN.md §"Search") builds its
     * search query as a `LIKE` filter directly against these column names,
     * so relation-derived values (brand name, category names) can't be
     * included here without breaking the query — surface those via a
     * dedicated filter/join instead if needed later.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'name' => $this->name,
            'sku' => $this->sku,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'min_price_paise' => $this->min_price_paise?->paise(),
            'max_price_paise' => $this->max_price_paise?->paise(),
            'is_active' => $this->is_active,
            'status' => $this->status?->value,
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return $this->is_active
            && $this->status === ProductStatus::Published
            && in_array($this->catalog_visibility, [CatalogVisibility::Visible, CatalogVisibility::SearchOnly], true);
    }

    /**
     * Active + published — the baseline any public storefront surface requires.
     */
    public function scopePublishedActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('status', ProductStatus::Published);
    }

    /**
     * Products that belong on catalog/listing surfaces (home, category, "shop
     * all"): visibility of Visible or CatalogOnly — never SearchOnly or Hidden.
     */
    public function scopeVisibleInCatalog(Builder $query): Builder
    {
        return $query->publishedActive()
            ->whereIn('catalog_visibility', [CatalogVisibility::Visible, CatalogVisibility::CatalogOnly]);
    }

    /**
     * Products that may be returned by search: Visible or SearchOnly — never
     * CatalogOnly or Hidden.
     */
    public function scopeVisibleInSearch(Builder $query): Builder
    {
        return $query->publishedActive()
            ->whereIn('catalog_visibility', [CatalogVisibility::Visible, CatalogVisibility::SearchOnly]);
    }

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

    /**
     * The image to represent the product: the one flagged primary, else the
     * first available. Centralises the fallback that storefront views (cards,
     * cart lines, search results) all need.
     */
    public function primaryImage(): ?Media
    {
        return $this->media->firstWhere('is_primary', true) ?? $this->media->first();
    }

    public function primaryImageUrl(): ?string
    {
        return $this->primaryImage()?->url();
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

    public function productRelations(): HasMany
    {
        return $this->hasMany(ProductRelation::class);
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
