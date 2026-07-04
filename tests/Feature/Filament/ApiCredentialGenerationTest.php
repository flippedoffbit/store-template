<?php

use App\Filament\Resources\ApiCredentials\Pages\CreateApiCredential;
use App\Models\ApiCredential;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function apiCredentialOwnerUser(): User
{
    $user = User::factory()->create();
    Role::findOrCreate('owner', 'web');
    $user->assignRole('owner');

    return $user;
}

test('creating a credential with a blank secret auto-generates key_id and secret', function () {
    $this->actingAs(apiCredentialOwnerUser());
    $target = User::factory()->create();

    Livewire::test(CreateApiCredential::class)
        ->fillForm([
            'user_id' => $target->id,
            'label' => 'Integration',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $credential = ApiCredential::first();

    expect($credential)->not->toBeNull()
        ->and($credential->key_id)->not->toBeEmpty()
        ->and($credential->secret_hash)->not->toBeEmpty();
});

test('creating a credential with an explicit secret hashes it correctly', function () {
    $this->actingAs(apiCredentialOwnerUser());
    $target = User::factory()->create();

    Livewire::test(CreateApiCredential::class)
        ->fillForm([
            'user_id' => $target->id,
            'label' => 'Integration',
            'key_id' => 'my-custom-key',
            'secret' => 'my-plaintext-secret',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $credential = ApiCredential::where('key_id', 'my-custom-key')->firstOrFail();

    expect(Hash::check('my-plaintext-secret', $credential->secret_hash))->toBeTrue();
});
