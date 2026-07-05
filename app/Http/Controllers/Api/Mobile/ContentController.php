<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Enums\PageSectionType;
use App\Enums\ProductStatus;
use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\CategoryResource;
use App\Http\Resources\Mobile\MenuResource;
use App\Http\Resources\Mobile\PageResource;
use App\Http\Resources\Mobile\ProductResource;
use App\Http\Resources\Mobile\TestimonialResource;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Menu;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

/**
 * Read-only CMS surface: pages, navigation menus, FAQs, testimonials, and the
 * composed homepage sections. Mirrors the Livewire PageShow, Faqs and Home
 * components and the theme section partials.
 */
class ContentController extends Controller
{
    public function page(Page $page): PageResource
    {
        abort_unless($page->status === PublishStatus::Published, 404);

        return new PageResource($page);
    }

    public function menus(): AnonymousResourceCollection
    {
        $menus = Menu::query()->get()->each($this->loadMenuTree(...));

        return MenuResource::collection($menus);
    }

    public function menuByLocation(string $location): MenuResource
    {
        $menu = Menu::query()->where('location', $location)->firstOrFail();

        $this->loadMenuTree($menu);

        return new MenuResource($menu);
    }

    public function faqs(): JsonResponse
    {
        $faqs = Faq::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $categorized = $faqs->pluck('category')->filter()->unique()->count() > 1;

        $map = fn (Faq $faq): array => [
            'id' => $faq->id,
            'question' => $faq->question,
            'answer' => $faq->answer,
            'category' => $faq->category,
            'sort_order' => $faq->sort_order,
        ];

        return response()->json([
            'data' => $faqs->map($map)->values(),
            'grouped' => $categorized
                ? $faqs->groupBy(fn (Faq $faq) => $faq->category ?? 'General')
                    ->map(fn ($group) => $group->map($map)->values())
                : null,
        ]);
    }

    public function testimonials(): AnonymousResourceCollection
    {
        $testimonials = Testimonial::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return TestimonialResource::collection($testimonials);
    }

    public function home(): JsonResponse
    {
        $sections = PageSection::active()
            ->forPage('home')
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'data' => $sections->map(fn (PageSection $section) => [
                'type' => $section->type->value,
                'title' => $section->title,
                'settings' => $section->settings ?? [],
                'data' => $this->resolveSectionData($section),
            ])->values(),
        ]);
    }

    /**
     * Resolve the payload for a homepage section, replicating the queries in
     * the theme section partials.
     */
    private function resolveSectionData(PageSection $section): mixed
    {
        $settings = $section->settings ?? [];

        return match ($section->type) {
            PageSectionType::FeaturedProducts => ProductResource::collection(
                $this->featuredProducts($settings),
            ),
            PageSectionType::CategoryGrid => CategoryResource::collection(
                $this->gridCategories($settings),
            ),
            PageSectionType::Testimonials => TestimonialResource::collection(
                Testimonial::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->limit((int) ($settings['testimonials_limit'] ?? 6))
                    ->get(),
            ),
            // hero / banner / newsletter: settings passthrough, no query.
            default => $settings,
        };
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function featuredProducts(array $settings): Collection
    {
        $ids = $settings['featured_product_ids'] ?? [];
        $limit = (int) ($settings['featured_limit'] ?? 8);

        if (! empty($ids)) {
            return Product::query()
                ->whereIn('id', $ids)
                ->where('is_active', true)
                ->with('media')
                ->take($limit)
                ->get();
        }

        return Product::query()
            ->where('is_active', true)
            ->where('status', ProductStatus::Published)
            ->with('media')
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function gridCategories(array $settings): Collection
    {
        $ids = $settings['category_grid_category_ids'] ?? [];

        if (! empty($ids)) {
            return Category::query()
                ->whereIn('id', $ids)
                ->where('is_active', true)
                ->get();
        }

        return Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Eager-load a menu's top-level items with up to three nested levels of
     * children, each ordered by sort_order.
     */
    private function loadMenuTree(Menu $menu): void
    {
        $menu->load(['items' => fn ($q) => $q
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->with(['children' => fn ($c) => $c
                ->orderBy('sort_order')
                ->with(['children' => fn ($cc) => $cc->orderBy('sort_order')])]),
        ]);
    }
}
