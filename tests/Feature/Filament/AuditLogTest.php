<?php

use App\Filament\Pages\AuditLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('updating a logged model creates an activity entry visible on the audit log page', function () {
    $user = User::factory()->create();
    Role::findOrCreate('owner', 'web');
    $user->assignRole('owner');
    $this->actingAs($user);

    $order = Order::factory()->create(['customer_note' => 'original']);
    $order->update(['customer_note' => 'updated']);

    expect(Activity::where('subject_type', Order::class)->where('subject_id', $order->id)->exists())->toBeTrue();

    Livewire::test(AuditLog::class)->assertCanSeeTableRecords(
        Activity::where('subject_type', Order::class)->where('subject_id', $order->id)->get()
    );
});
