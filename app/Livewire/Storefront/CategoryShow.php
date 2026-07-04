<?php

namespace App\Livewire\Storefront;

use App\Models\Category;
use App\Support\Money;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('theme::layouts.app')]
class CategoryShow extends Component
{
    use WithPagination;

    public Category $category;

    public ?string $minPrice = null;

    public ?string $maxPrice = null;

    public bool $inStockOnly = false;

    public function updated(string $property): void
    {
        if (in_array($property, ['minPrice', 'maxPrice', 'inStockOnly'], true)) {
            $this->resetPage();
        }
    }

    #[Computed]
    public function products()
    {
        $query = $this->category->products()->with('media');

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
