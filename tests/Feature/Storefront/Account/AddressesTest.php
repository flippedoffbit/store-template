<?php

use App\Livewire\Storefront\Account\Addresses;
use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a user can create a new address', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Addresses::class)
        ->set('name', 'Jane Doe')
        ->set('line1', '221B Baker Street')
        ->set('city', 'Mumbai')
        ->set('state', 'Maharashtra')
        ->set('pincode', '400001')
        ->call('save')
        ->assertHasNoErrors();

    expect($user->addresses()->where('name', 'Jane Doe')->exists())->toBeTrue();
});

test('marking an address as default billing unsets any previous default for that user', function () {
    $user = User::factory()->create();

    $first = Address::factory()->create(['user_id' => $user->id, 'is_default_billing' => true]);
    $second = Address::factory()->create(['user_id' => $user->id, 'is_default_billing' => false]);

    Livewire::actingAs($user)
        ->test(Addresses::class)
        ->call('makeDefaultBilling', $second->id);

    expect($first->fresh()->is_default_billing)->toBeFalse();
    expect($second->fresh()->is_default_billing)->toBeTrue();
});

test('marking an address as default shipping unsets any previous default for that user', function () {
    $user = User::factory()->create();

    $first = Address::factory()->create(['user_id' => $user->id, 'is_default_shipping' => true]);
    $second = Address::factory()->create(['user_id' => $user->id, 'is_default_shipping' => false]);

    Livewire::actingAs($user)
        ->test(Addresses::class)
        ->call('makeDefaultShipping', $second->id);

    expect($first->fresh()->is_default_shipping)->toBeFalse();
    expect($second->fresh()->is_default_shipping)->toBeTrue();
});

test('a user cannot set another users address as default', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherAddress = Address::factory()->create(['user_id' => $otherUser->id, 'is_default_billing' => false]);

    Livewire::actingAs($user)
        ->test(Addresses::class)
        ->call('makeDefaultBilling', $otherAddress->id);

    expect($otherAddress->fresh()->is_default_billing)->toBeFalse();
});
