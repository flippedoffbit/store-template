<?php

use App\Livewire\Storefront\Account\Overview;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('overview shows the users recent orders', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $user->id, 'number' => 'ORD-OVERVIEW1']);

    Livewire::actingAs($user)
        ->test(Overview::class)
        ->assertOk()
        ->assertSee($order->number);
});

test('overview shows an empty state when the user has no orders', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Overview::class)
        ->assertOk()
        ->assertSee('placed any orders');
});
