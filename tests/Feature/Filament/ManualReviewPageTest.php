<?php

use App\Filament\Pages\ManualReview;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function reviewUser(string $role): User
{
    $user = User::factory()->create();
    Role::findOrCreate($role, 'web');
    $user->assignRole($role);

    return $user;
}

test('an owner can mark a manual_review payment paid with a reason', function () {
    $this->actingAs(reviewUser('owner'));
    $gateway = PaymentGateway::factory()->create();
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'manual_review']);

    Livewire::test(ManualReview::class)
        ->callTableAction('markPaid', $payment, data: ['reason' => 'confirmed bank transfer'])
        ->assertHasNoTableActionErrors();

    expect($payment->fresh()->state->value)->toBe('paid');
});

test('a support user cannot see the mark-paid/mark-failed actions', function () {
    $this->actingAs(reviewUser('support'));
    $gateway = PaymentGateway::factory()->create();
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'manual_review']);

    Livewire::test(ManualReview::class)
        ->assertTableActionHidden('markPaid', $payment)
        ->assertTableActionHidden('markFailed', $payment);
});

test('mark-failed requires a non-empty reason', function () {
    $this->actingAs(reviewUser('owner'));
    $gateway = PaymentGateway::factory()->create();
    $payment = Payment::factory()->create(['payment_gateway_id' => $gateway->id, 'state' => 'manual_review']);

    Livewire::test(ManualReview::class)
        ->callTableAction('markFailed', $payment, data: ['reason' => ''])
        ->assertHasTableActionErrors(['reason' => 'required']);

    expect($payment->fresh()->state->value)->toBe('manual_review');
});
