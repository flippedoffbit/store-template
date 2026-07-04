<?php

namespace App\Livewire\Storefront;

use App\Models\Faq;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class Faqs extends Component
{
    public function render()
    {
        $faqs = Faq::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        $categorized = $faqs->pluck('category')->filter()->unique()->count() > 1;

        return view('theme::pages.faqs', [
            'faqs' => $faqs,
            'grouped' => $categorized ? $faqs->groupBy(fn (Faq $faq) => $faq->category) : null,
        ]);
    }
}
