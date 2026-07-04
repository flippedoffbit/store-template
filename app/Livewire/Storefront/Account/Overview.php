<?php

namespace App\Livewire\Storefront\Account;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class Overview extends Component
{
    public function render()
    {
        $orders = auth()->user()->orders()->latest()->take(5)->get();

        return view('theme::pages.account.overview', [
            'orders' => $orders,
        ]);
    }
}
