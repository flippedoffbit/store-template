<?php

namespace App\Livewire\Storefront;

use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Support\Seo\JsonLd;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class ProductShow extends Component
{
    public Product $product;

    public function mount(): void
    {
        // Route-model binding resolves any product by slug; a draft or
        // deactivated product must not be publicly viewable. (A published but
        // "hidden" product stays reachable by direct URL by design.)
        abort_unless(
            $this->product->is_active && $this->product->status === ProductStatus::Published,
            404,
        );
    }

    public function render()
    {
        $this->product->loadMissing(['media', 'brand']);

        $reviews = $this->product->reviews()
            ->where('status', ReviewStatus::Approved)
            ->latest()
            ->get();

        $relatedProducts = $this->product->relatedProducts()
            ->visibleInCatalog()
            ->with('media')
            ->take(4)
            ->get();

        $primaryMedia = $this->product->media->firstWhere('is_primary', true) ?? $this->product->media->first();

        return view('theme::pages.product-show', [
            'reviews' => $reviews,
            'relatedProducts' => $relatedProducts,
        ])->layout('theme::layouts.app', [
            'title' => $this->product->meta_title ?? $this->product->name,
            'metaDescription' => $this->product->meta_description ?? $this->product->short_description,
            'ogImage' => $primaryMedia ? Storage::disk($primaryMedia->disk)->url($primaryMedia->path) : null,
            'jsonLd' => JsonLd::product($this->product),
        ]);
    }
}
