<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\CategoryResource;
use App\Http\Resources\Mobile\ProductResource;
use App\Models\Category;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Category tree + a single category's filtered product listing, mirroring the
 * Livewire CategoryShow component (price band + in-stock filters).
 */
class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->withCount('products')
            ->get();

        return CategoryResource::collection($categories);
    }

    public function show(Request $request, Category $category): JsonResource
    {
        $validated = $request->validate([
            'min_price' => ['nullable', 'string', 'regex:/^\d+(\.\d{1,2})?$/'],
            'max_price' => ['nullable', 'string', 'regex:/^\d+(\.\d{1,2})?$/'],
            'in_stock' => ['nullable', 'boolean'],
        ]);

        $query = $category->products()->with('media', 'brand');

        if (! empty($validated['min_price'])) {
            $query->where('min_price_paise', '>=', Money::ofRupees($validated['min_price'])->paise());
        }

        if (! empty($validated['max_price'])) {
            $query->where('max_price_paise', '<=', Money::ofRupees($validated['max_price'])->paise());
        }

        if ($request->boolean('in_stock')) {
            $query->whereHas('variants.inventoryItem', fn ($inventory) => $inventory->whereColumn('on_hand', '>', 'reserved'));
        }

        return ProductResource::collection($query->paginate(12))
            ->additional(['category' => new CategoryResource($category)]);
    }
}
