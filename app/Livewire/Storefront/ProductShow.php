<?php

namespace App\Livewire\Storefront;

use App\Enums\ReviewStatus;
use App\Models\Product;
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

        return view('theme::pages.product-show', [
            'reviews' => $reviews,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
