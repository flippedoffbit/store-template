<?php

namespace App\Livewire\Storefront\Account;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('theme::layouts.app')]
class OrderHistory extends Component
{
    use WithPagination;

    public function render()
    {
        $orders = auth()->user()->orders()->latest()->paginate(10);

        return view('theme::pages.account.order-history', [
            'orders' => $orders,
        ]);
    }
}
