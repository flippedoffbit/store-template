<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\ProductResource;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Catalog listing + detail, mirroring the Livewire storefront (Home cards,
 * ProductShow and ProductVariantPicker). The variant matrix the web picker
 * precomputes in mount() is emitted here under `variant_picker` so a native
 * client can do the same pure-array swatch resolution offline.
 */
class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::query()
            ->where('is_active', true)
            ->where('status', ProductStatus::Published)
            ->with('media', 'brand');

        if ($category = $request->query('category')) {
            $query->whereHas('categories', fn ($q) => $q->where('slug', $category));
        }

        if ($brand = $request->query('brand')) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $brand));
        }

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        match ($request->query('sort')) {
            'price_asc' => $query->orderBy('min_price_paise'),
            'price_desc' => $query->orderByDesc('min_price_paise'),
            'newest' => $query->orderByDesc('published_at'),
            default => $query->latest('id'),
        };

        return ProductResource::collection($query->paginate(12));
    }

    public function show(Request $request, Product $product): JsonResource
    {
        abort_unless($product->is_active && $product->status === ProductStatus::Published, 404);

        $product->loadMissing([
            'media',
            'brand',
            'variants.attributeValues',
            'variants.inventoryItem',
            'tabs',
            'relatedProducts.media',
        ]);

        $this->recordView($request, $product);

        return (new ProductResource($product))->additional([
            'variant_picker' => $this->buildVariantPicker($product),
            'related_products' => ProductResource::collection($product->relatedProducts),
            'reviews_summary' => [
                'rating_avg' => $product->rating_avg !== null ? (float) $product->rating_avg : null,
                'rating_count' => (int) $product->rating_count,
            ],
        ]);
    }

    public function recentlyViewed(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $token = $request->header(MobileController::CART_TOKEN_HEADER);

        if (! $user && ! $token) {
            return ProductResource::collection(collect());
        }

        $productIds = ProductView::query()
            ->when(
                $user,
                fn ($q) => $q->where('user_id', $user->id),
                fn ($q) => $q->where('session_token', $token),
            )
            ->orderByDesc('viewed_at')
            ->pluck('product_id')
            ->unique()
            ->take(20)
            ->values();

        if ($productIds->isEmpty()) {
            return ProductResource::collection(collect());
        }

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->where('is_active', true)
            ->where('status', ProductStatus::Published)
            ->with('media', 'brand')
            ->get()
            ->sortBy(fn (Product $product) => $productIds->search($product->id))
            ->values();

        return ProductResource::collection($products);
    }

    /**
     * Record a recently-viewed row. Never allowed to break the response —
     * a failed insert (e.g. transient DB error) is swallowed.
     */
    private function recordView(Request $request, Product $product): void
    {
        try {
            ProductView::create([
                'product_id' => $product->id,
                'user_id' => $request->user()?->id,
                'session_token' => $request->header(MobileController::CART_TOKEN_HEADER),
                'viewed_at' => now(),
            ]);
        } catch (Throwable) {
            // Analytics best-effort only.
        }
    }

    /**
     * Replicates ProductVariantPicker::mount(): the variant-defining
     * attributes (swatches) and the variant index keyed by a stable
     * "attrId:valueId|..." signature (sorted by attribute id).
     *
     * @return array{defining_attributes: array<int, array<string, mixed>>, variant_index: array<string, array<string, mixed>>}
     */
    private function buildVariantPicker(Product $product): array
    {
        $variants = $product->variants()
            ->where('is_active', true)
            ->with(['attributeValues', 'inventoryItem'])
            ->orderBy('position')
            ->get();

        return [
            'defining_attributes' => $this->buildDefiningAttributes($product, $variants),
            'variant_index' => $this->buildVariantIndex($variants),
        ];
    }

    /**
     * @param  Collection<int, ProductVariant>  $variants
     * @return array<int, array<string, mixed>>
     */
    private function buildDefiningAttributes(Product $product, Collection $variants): array
    {
        $pivotRows = $product->attributes()
            ->wherePivot('is_variation', true)
            ->orderBy('product_attribute.position')
            ->get();

        $valuesById = AttributeValue::query()
            ->whereIn('id', $variants->flatMap(fn (ProductVariant $variant) => $variant->attributeValues->pluck('id')))
            ->get()
            ->keyBy('id');

        $result = [];

        foreach ($pivotRows as $attribute) {
            $rawOptions = $attribute->pivot->options;
            $optionIds = is_array($rawOptions)
                ? collect($rawOptions)
                : collect(json_decode($rawOptions ?? '[]', true) ?: []);

            // Fall back to whatever values this attribute's variants actually
            // use when the pivot's options subset isn't populated.
            if ($optionIds->isEmpty()) {
                $optionIds = $variants
                    ->flatMap(fn (ProductVariant $variant) => $variant->attributeValues)
                    ->filter(fn (AttributeValue $value) => (int) $value->pivot->attribute_id === (int) $attribute->id)
                    ->pluck('id')
                    ->unique();
            }

            $values = $optionIds
                ->map(fn ($id) => $valuesById->get($id))
                ->filter()
                ->sortBy('sort_order')
                ->values()
                ->map(fn (AttributeValue $value) => [
                    'id' => $value->id,
                    'value' => $value->value,
                    'label' => $value->label ?? $value->value,
                    'color_hex' => $value->color_hex,
                    'image_path' => $value->image_path,
                ])
                ->all();

            if ($values === []) {
                continue;
            }

            $result[] = [
                'attribute_id' => $attribute->id,
                'attribute_name' => $attribute->name,
                'attribute_type' => $attribute->type->value,
                'values' => $values,
            ];
        }

        return $result;
    }

    /**
     * @param  Collection<int, ProductVariant>  $variants
     * @return array<string, array{variant_id: int, available: int, price: array{paise: int, formatted: string}}>
     */
    private function buildVariantIndex(Collection $variants): array
    {
        $index = [];

        foreach ($variants as $variant) {
            $combo = $variant->attributeValues
                ->mapWithKeys(fn (AttributeValue $value) => [(int) $value->pivot->attribute_id => $value->id])
                ->all();

            $index[$this->buildSignature($combo)] = [
                'variant_id' => $variant->id,
                'available' => $variant->available(),
                'price' => [
                    'paise' => $variant->price_paise->paise(),
                    'formatted' => $variant->price_paise->format(),
                ],
            ];
        }

        return $index;
    }

    /**
     * @param  array<int, int>  $combo
     */
    private function buildSignature(array $combo): string
    {
        ksort($combo);

        return collect($combo)
            ->map(fn (int $valueId, int $attributeId) => "{$attributeId}:{$valueId}")
            ->implode('|');
    }
}
