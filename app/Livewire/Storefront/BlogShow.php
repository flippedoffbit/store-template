<?php

namespace App\Livewire\Storefront;

use App\Enums\PublishStatus;
use App\Models\Post;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class BlogShow extends Component
{
    public Post $post;

    public function mount(): void
    {
        abort_unless(
            $this->post->status === PublishStatus::Published
                && ($this->post->published_at === null || $this->post->published_at->isPast()),
            404,
        );

        $this->post->load(['categories', 'tags', 'author']);
    }

    /** Up to 3 other published posts sharing a category (latest first). */
    #[Computed]
    public function relatedPosts()
    {
        $categoryIds = $this->post->categories->pluck('id');

        return Post::query()
            ->where('status', PublishStatus::Published)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->whereKeyNot($this->post->id)
            ->when($categoryIds->isNotEmpty(), fn ($q) => $q->whereHas(
                'categories',
                fn ($c) => $c->whereIn('categories.id', $categoryIds),
            ))
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();
    }

    public function render()
    {
        $imagePath = $this->post->featured_image_path;

        return view('theme::pages.blog-show')->layout('theme::layouts.app', [
            'title' => $this->post->meta_title ?? $this->post->title,
            'metaDescription' => $this->post->meta_description ?? $this->post->excerpt,
            'ogImage' => $imagePath ? Storage::disk('public')->url($imagePath) : null,
        ]);
    }
}
