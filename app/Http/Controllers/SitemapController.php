<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHours(6), function () {
            $urls = [
                ['loc' => route('home'), 'lastmod' => now()],
                ...Product::query()->where('is_active', true)->where('status', ProductStatus::Published)
                    ->get(['slug', 'updated_at'])
                    ->map(fn (Product $product) => ['loc' => route('product.show', $product), 'lastmod' => $product->updated_at]),
                ...Category::query()->where('is_active', true)
                    ->get(['slug', 'updated_at'])
                    ->map(fn (Category $category) => ['loc' => route('category.show', $category), 'lastmod' => $category->updated_at]),
                ...Page::query()->where('status', PublishStatus::Published)
                    ->get(['slug', 'updated_at'])
                    ->map(fn (Page $page) => ['loc' => route('pages.show', $page), 'lastmod' => $page->updated_at]),
                ['loc' => route('blog.index'), 'lastmod' => now()],
                ...Post::query()->where('status', PublishStatus::Published)
                    ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
                    ->get(['slug', 'updated_at'])
                    ->map(fn (Post $post) => ['loc' => route('blog.show', $post), 'lastmod' => $post->updated_at]),
            ];

            return view('sitemap.index', ['urls' => $urls])->render();
        });

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}
