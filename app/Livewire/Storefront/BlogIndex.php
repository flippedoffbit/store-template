<?php

namespace App\Livewire\Storefront;

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Post;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('theme::layouts.app')]
class BlogIndex extends Component
{
    use WithPagination;

    /** Category slug filter, persisted in the URL (?category=...). */
    #[Url(except: '')]
    public string $category = '';

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function posts()
    {
        return Post::query()
            ->where('status', PublishStatus::Published)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->when($this->category !== '', fn ($q) => $q->whereHas(
                'categories',
                fn ($c) => $c->where('categories.slug', $this->category),
            ))
            ->with('categories')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12);
    }

    /**
     * Categories that actually have published posts — used for the filter
     * chip row (blog categories reuse the shared Category model).
     */
    #[Computed]
    public function categories()
    {
        return Category::query()
            ->whereHas('posts', fn ($q) => $q->where('status', PublishStatus::Published))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
    }

    public function render()
    {
        return view('theme::pages.blog-index')->layout('theme::layouts.app', [
            'title' => 'Blog',
            'metaDescription' => 'News, guides and stories from '.app(\App\Support\StoreSettings::class)->siteName().'.',
        ]);
    }
}
