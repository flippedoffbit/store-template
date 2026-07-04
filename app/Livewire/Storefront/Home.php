<?php

namespace App\Livewire\Storefront;

use App\Enums\NewsletterStatus;
use App\Models\NewsletterSubscriber;
use App\Models\PageSection;
use App\Support\Seo\JsonLd;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class Home extends Component
{
    public string $newsletterEmail = '';

    #[Computed]
    public function sections()
    {
        return PageSection::active()->forPage('home')->orderBy('sort_order')->get();
    }

    public function subscribeToNewsletter(): void
    {
        $this->validate([
            'newsletterEmail' => ['required', 'email'],
        ]);

        NewsletterSubscriber::firstOrCreate(
            ['email' => $this->newsletterEmail],
            [
                'status' => NewsletterStatus::Subscribed,
                'source' => 'homepage',
                'confirmed_at' => now(),
            ],
        );

        $this->newsletterEmail = '';
        session()->flash('status', 'Thanks for subscribing!');
    }

    public function render()
    {
        return view('theme::pages.home')->layout('theme::layouts.app', [
            'jsonLd' => JsonLd::organization(),
        ]);
    }
}
