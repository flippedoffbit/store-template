<?php

namespace App\Livewire\Storefront\Account;

use App\Domain\Marketing\Services\ReferralService;
use App\Models\Referral;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class Referrals extends Component
{
    public string $friendEmail = '';

    public ?string $statusMessage = null;

    public function invite(ReferralService $service): void
    {
        $this->validate(['friendEmail' => 'required|email']);

        $service->invite(auth()->user(), $this->friendEmail);

        $this->reset('friendEmail');
        $this->statusMessage = 'Invitation sent!';
    }

    public function render()
    {
        return view('theme::pages.account.referrals', [
            'referrals' => Referral::query()
                ->where('referrer_user_id', auth()->id())
                ->latest()
                ->get(),
        ]);
    }
}
