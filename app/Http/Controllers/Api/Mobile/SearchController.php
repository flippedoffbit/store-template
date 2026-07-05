<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Scout-backed catalog search, mirroring the Livewire SearchResults (full
 * paginated page) and Search (typeahead suggestions) components. The
 * `database` Scout driver needs the active/published constraints applied
 * explicitly — see the source components.
 */
class SearchController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            // Empty query → an empty (but well-formed) paginated page.
            return ProductResource::collection(
                Product::query()->whereRaw('1 = 0')->paginate(12),
            );
        }

        $results = Product::search($q)
            ->where('is_active', true)
            ->where('status', ProductStatus::Published->value)
            ->paginate(12);

        $results->getCollection()->load('media', 'brand');

        return ProductResource::collection($results);
    }

    public function suggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json(['data' => []]);
        }

        $results = Product::search($q)
            ->where('is_active', true)
            ->where('status', ProductStatus::Published->value)
            ->take(5)
            ->get()
            ->load('media');

        return response()->json([
            'data' => $results->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'primary_image_url' => $product->primaryImageUrl(),
                'min_price' => $product->min_price_paise !== null ? [
                    'paise' => $product->min_price_paise->paise(),
                    'formatted' => $product->min_price_paise->format(),
                ] : null,
            ])->values(),
        ]);
    }
}
