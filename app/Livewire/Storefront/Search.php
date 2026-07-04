<?php

namespace App\Livewire\Storefront;

use App\Enums\ProductStatus;
use App\Models\Product;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Search extends Component
{
    public string $query = '';

    #[Computed]
    public function results()
    {
        if (trim($this->query) === '') {
            return collect();
        }

        // The configured `database` Scout driver doesn't maintain a
        // separate index, so `shouldBeSearchable()` never actually filters
        // results at search time — constrain explicitly here instead.
        return Product::search($this->query)
            ->where('is_active', true)
            ->where('status', ProductStatus::Published->value)
            ->take(5)
            ->get()
            ->load('media');
    }

    public function render()
    {
        return view('theme::livewire.search');
    }
}
