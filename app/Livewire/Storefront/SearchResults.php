<?php

namespace App\Livewire\Storefront;

use App\Enums\CatalogVisibility;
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
        if (trim($this->query) !== '') {
            // See Search::results() — the `database` Scout driver needs
            // this constrained explicitly, `shouldBeSearchable()` alone
            // doesn't filter results for this driver.
            $results = Product::search($this->query)
                ->where('is_active', true)
                ->where('status', ProductStatus::Published->value)
                ->whereIn('catalog_visibility', [CatalogVisibility::Visible->value, CatalogVisibility::SearchOnly->value])
                ->paginate(12);
        } else {
            // No query = browse the whole catalogue (the "Shop All" page),
            // which is a catalog surface, so it respects catalog visibility.
            $results = Product::query()
                ->visibleInCatalog()
                ->latest('published_at')
                ->paginate(12);
        }

        $results->getCollection()->load('media');

        return view('theme::pages.search-results', [
            'results' => $results,
        ]);
    }
}
