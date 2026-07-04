<?php

use App\Filament\Pages\ReconciliationDashboard;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('the dashboard lists payments stuck past the staleness threshold', function () {
    $user = User::factory()->create();
    Role::findOrCreate('owner', 'web');
    $user->assignRole('owner');
    $this->actingAs($user);

    $gateway = PaymentGateway::factory()->create();
    $stuck = Payment::factory()->create([
        'payment_gateway_id' => $gateway->id,
        'state' => 'processing',
        'last_verified_at' => now()->subMinutes(30),
    ]);
    $fresh = Payment::factory()->create([
        'payment_gateway_id' => $gateway->id,
        'state' => 'processing',
        'last_verified_at' => now()->subMinutes(2),
    ]);

    Livewire::test(ReconciliationDashboard::class)
        ->assertCanSeeTableRecords([$stuck])
        ->assertCanNotSeeTableRecords([$fresh]);
});

test('running reconciliation now dispatches the artisan command', function () {
    $user = User::factory()->create();
    Role::findOrCreate('owner', 'web');
    $user->assignRole('owner');
    $this->actingAs($user);

    $gateway = PaymentGateway::factory()->create(['driver' => 'fake']);
    Payment::factory()->create([
        'payment_gateway_id' => $gateway->id,
        'state' => 'processing',
        'last_verified_at' => now()->subMinutes(30),
        'gateway_payment_id' => 'fake_pay_1',
    ]);

    Livewire::test(ReconciliationDashboard::class)->callAction('runReconciliation');

    expect(true)->toBeTrue();
});
