<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\BrandResource;
use App\Http\Resources\Mobile\ProductResource;
use App\Models\Brand;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $brands = Brand::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return BrandResource::collection($brands);
    }

    public function show(Brand $brand): JsonResource
    {
        $products = $brand->products()
            ->where('is_active', true)
            ->where('status', ProductStatus::Published)
            ->with('media', 'brand')
            ->paginate(12);

        return ProductResource::collection($products)
            ->additional(['brand' => new BrandResource($brand)]);
    }
}
