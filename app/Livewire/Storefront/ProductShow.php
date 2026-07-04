<?php

namespace App\Livewire\Storefront;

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

    public function render()
    {
        $this->product->loadMissing(['media', 'brand']);

        $reviews = $this->product->reviews()
            ->where('status', ReviewStatus::Approved)
            ->latest()
            ->get();

        $relatedProducts = $this->product->relatedProducts()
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
