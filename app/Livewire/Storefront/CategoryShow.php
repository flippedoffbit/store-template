<?php

namespace App\Livewire\Storefront;

use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('theme::layouts.app')]
class CategoryShow extends Component
{
    use WithPagination;

    public Category $category;

    #[Url(except: '')]
    public ?string $minPrice = null;

    #[Url(except: '')]
    public ?string $maxPrice = null;

    #[Url(except: false)]
    public bool $inStockOnly = false;

    /** Selected brand slugs. */
    #[Url(as: 'brands', except: [])]
    public array $selectedBrands = [];

    /** Selected attribute-value ids (flat; grouped per attribute at query time). */
    #[Url(as: 'attrs', except: [])]
    public array $selectedValues = [];

    /** '' = newest first. Other options: price_asc, price_desc. */
    #[Url(except: '')]
    public string $sort = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['minPrice', 'maxPrice', 'inStockOnly', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function toggleBrand(string $slug): void
    {
        $this->selectedBrands = in_array($slug, $this->selectedBrands, true)
            ? array_values(array_diff($this->selectedBrands, [$slug]))
            : [...$this->selectedBrands, $slug];

        $this->resetPage();
    }

    public function toggleValue(int $valueId): void
    {
        $ids = array_map(intval(...), $this->selectedValues);

        $this->selectedValues = in_array($valueId, $ids, true)
            ? array_values(array_diff($ids, [$valueId]))
            : [...$ids, $valueId];

        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('minPrice', 'maxPrice', 'inStockOnly', 'selectedBrands', 'selectedValues');
        $this->resetPage();
    }

    #[Computed]
    public function activeFilterCount(): int
    {
        return count($this->selectedBrands)
            + count($this->selectedValues)
            + (filled($this->minPrice) ? 1 : 0)
            + (filled($this->maxPrice) ? 1 : 0)
            + ($this->inStockOnly ? 1 : 0);
    }

    /**
     * Every visible product under this category (incl. sub-categories),
     * BEFORE user filters — the facet lists and counts are derived from this
     * so options don't vanish as soon as one of them is picked.
     */
    private function baseQuery(): Builder
    {
        $categoryIds = $this->category->descendants()->pluck('id')->push($this->category->id);

        return Product::query()
            ->visibleInCatalog()
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds));
    }

    /**
     * Facet data for the sidebar.
     *
     * @return array{
     *     brands: array<int, object{id: int, name: string, slug: string, product_count: int}>,
     *     attributes: array<int, array{id: int, name: string, values: array<int, object>}>
     * }
     */
    #[Computed]
    public function facets(): array
    {
        $productIds = $this->baseQuery()->select('products.id');

        $brands = DB::table('brands')
            ->join('products', 'products.brand_id', '=', 'brands.id')
            ->whereIn('products.id', $productIds)
            ->groupBy('brands.id', 'brands.name', 'brands.slug', 'brands.sort_order')
            ->orderBy('brands.sort_order')
            ->orderBy('brands.name')
            ->selectRaw('brands.id, brands.name, brands.slug, count(distinct products.id) as product_count')
            ->get()
            ->all();

        // Global attributes only (product_id null) — per-product custom
        // attributes aren't meaningful as cross-catalog facets.
        $rows = DB::table('product_attribute_value as pav')
            ->join('product_variants as pv', 'pv.id', '=', 'pav.product_variant_id')
            ->join('attribute_values as av', 'av.id', '=', 'pav.attribute_value_id')
            ->join('attributes as a', 'a.id', '=', 'av.attribute_id')
            ->whereNull('a.product_id')
            ->whereIn('pv.product_id', $productIds)
            ->groupBy('a.id', 'a.name', 'a.sort_order', 'av.id', 'av.label', 'av.value', 'av.color_hex', 'av.sort_order')
            ->orderBy('a.sort_order')
            ->orderBy('av.sort_order')
            ->selectRaw('a.id as attribute_id, a.name as attribute_name, av.id as value_id, av.label, av.value, av.color_hex, count(distinct pv.product_id) as product_count')
            ->get();

        $attributes = [];

        foreach ($rows as $row) {
            $attributes[$row->attribute_id] ??= ['id' => $row->attribute_id, 'name' => $row->attribute_name, 'values' => []];
            $attributes[$row->attribute_id]['values'][] = $row;
        }

        return ['brands' => $brands, 'attributes' => array_values($attributes)];
    }

    #[Computed]
    public function products()
    {
        $query = $this->baseQuery()->with('media');

        if (filled($this->minPrice)) {
            $query->where('min_price_paise', '>=', Money::ofRupees($this->minPrice)->paise());
        }

        if (filled($this->maxPrice)) {
            $query->where('max_price_paise', '<=', Money::ofRupees($this->maxPrice)->paise());
        }

        if ($this->inStockOnly) {
            $query->whereHas('variants.inventoryItem', function ($inventory) {
                $inventory->whereColumn('on_hand', '>', 'reserved');
            });
        }

        if ($this->selectedBrands !== []) {
            $query->whereHas('brand', fn ($q) => $q->whereIn('slug', $this->selectedBrands));
        }

        // OR within an attribute (Red or Blue), AND across attributes
        // (Colour AND Size) — the standard faceted-search contract.
        $selectedByAttribute = AttributeValue::query()
            ->whereIn('id', array_map(intval(...), $this->selectedValues))
            ->get(['id', 'attribute_id'])
            ->groupBy('attribute_id');

        foreach ($selectedByAttribute as $values) {
            $query->whereHas(
                'variants.attributeValues',
                fn ($q) => $q->whereIn('attribute_values.id', $values->pluck('id')),
            );
        }

        match ($this->sort) {
            'price_asc' => $query->orderBy('min_price_paise'),
            'price_desc' => $query->orderByDesc('min_price_paise'),
            default => $query->latest('id'),
        };

        return $query->paginate(12);
    }

    public function render()
    {
        return view('theme::pages.category-show')->layout('theme::layouts.app', [
            'title' => $this->category->meta_title ?? $this->category->name,
            'metaDescription' => $this->category->meta_description,
        ]);
    }
}
