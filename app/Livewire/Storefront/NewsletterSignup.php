<?php

namespace App\Livewire\Storefront;

use App\Enums\NewsletterStatus;
use App\Models\NewsletterSubscriber;
use Livewire\Component;

/**
 * Compact newsletter signup rendered in the storefront footer (toggleable
 * from Appearance → Footer). Same subscribe semantics as the home-page
 * newsletter section, but self-contained so the layout can embed it on
 * every page.
 */
class NewsletterSignup extends Component
{
    public string $email = '';

    public bool $subscribed = false;

    public function subscribe(): void
    {
        $this->validate([
            'email' => ['required', 'email'],
        ]);

        NewsletterSubscriber::firstOrCreate(
            ['email' => $this->email],
            [
                'status' => NewsletterStatus::Subscribed,
                'source' => 'footer',
                'confirmed_at' => now(),
            ],
        );

        $this->email = '';
        $this->subscribed = true;
    }

    public function render()
    {
        return view('theme::livewire.newsletter-signup');
    }
}
