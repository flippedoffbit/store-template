<?php

use App\Livewire\Storefront\Account\OrderShow;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a user can view their own order', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $user->id]);

    // Pass a freshly-queried instance: route-model binding always resolves a
    // brand-new model from the DB, so every cast attribute (including the
    // Money fields, which fall back to their DB-level defaults) is populated
    // — unlike the in-memory instance returned directly by the factory.
    Livewire::actingAs($user)
        ->test(OrderShow::class, ['order' => $order->fresh()])
        ->assertOk()
        ->assertSee($order->number);
});

test('a user cannot view another users order', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $owner->id]);

    Livewire::actingAs($intruder)
        ->test(OrderShow::class, ['order' => $order])
        ->assertForbidden();
});
