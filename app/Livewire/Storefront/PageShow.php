<?php

namespace App\Livewire\Storefront;

use App\Enums\PublishStatus;
use App\Models\Page;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class PageShow extends Component
{
    public Page $page;

    public function mount(): void
    {
        abort_unless($this->page->status === PublishStatus::Published, 404);
    }

    public function render()
    {
        return view('theme::pages.page-show')->layout('theme::layouts.app', [
            'title' => $this->page->meta_title ?? $this->page->title,
            'metaDescription' => $this->page->meta_description,
        ]);
    }
}
