<?php

namespace App\Livewire\Storefront\Account;

use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class OrderShow extends Component
{
    public Order $order;

    public function mount(): void
    {
        abort_unless($this->order->user_id === auth()->id(), 403);
    }

    public function render()
    {
        $this->order->loadMissing(['items', 'addresses', 'payments', 'shipments']);

        return view('theme::pages.account.order-show');
    }
}
