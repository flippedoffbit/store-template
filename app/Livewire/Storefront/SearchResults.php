<?php

namespace App\Livewire\Storefront;

use App\Enums\ProductStatus;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('theme::layouts.app')]
class SearchResults extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $query = '';

    public function updatedQuery(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $results = null;

        if (trim($this->query) !== '') {
            // See Search::results() — the `database` Scout driver needs
            // this constrained explicitly, `shouldBeSearchable()` alone
            // doesn't filter results for this driver.
            $results = Product::search($this->query)
                ->where('is_active', true)
                ->where('status', ProductStatus::Published->value)
                ->paginate(12);
            $results->getCollection()->load('media');
        }

        return view('theme::pages.search-results', [
            'results' => $results,
        ]);
    }
}
