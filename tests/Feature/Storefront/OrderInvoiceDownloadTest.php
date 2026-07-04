<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('the owning user can download their invoice once generated', function () {
    Storage::fake('local');
    Storage::disk('local')->put('invoices/test.pdf', '%PDF-1.4 fake');

    $user = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $user->id, 'meta' => ['invoice_path' => 'invoices/test.pdf']]);

    $response = $this->actingAs($user)->get(route('account.orders.invoice', $order));

    $response->assertSuccessful();
});

test('another user cannot download someone else\'s invoice', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $owner->id, 'meta' => ['invoice_path' => 'invoices/test.pdf']]);

    $this->actingAs($intruder)->get(route('account.orders.invoice', $order))->assertForbidden();
});

test('a not-yet-generated invoice 404s', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $user->id, 'meta' => []]);

    $this->actingAs($user)->get(route('account.orders.invoice', $order))->assertNotFound();
});
