<?php

use App\Livewire\Storefront\Account\OrderHistory;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('order history only shows the authenticated users own orders', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $orderA = Order::factory()->create(['user_id' => $userA->id, 'number' => 'ORD-AAA11111']);
    $orderB = Order::factory()->create(['user_id' => $userB->id, 'number' => 'ORD-BBB22222']);

    Livewire::actingAs($userA)
        ->test(OrderHistory::class)
        ->assertSee($orderA->number)
        ->assertDontSee($orderB->number);
});
