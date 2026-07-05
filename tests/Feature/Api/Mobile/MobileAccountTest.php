<?php

use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('account endpoints require authentication', function () {
    $this->getJson('/api/mobile/v1/account/addresses')->assertUnauthorized();
    $this->getJson('/api/mobile/v1/account/orders')->assertUnauthorized();
    $this->getJson('/api/mobile/v1/wallet')->assertUnauthorized();
});

test('a user can create, list, and default an address', function () {
    Sanctum::actingAs(User::factory()->create());

    $create = $this->postJson('/api/mobile/v1/account/addresses', [
        'name' => 'Home', 'line1' => '1 MG Road', 'city' => 'Mumbai',
        'state' => 'Maharashtra', 'pincode' => '400001', 'country' => 'IN',
    ])->assertCreated();

    $id = $create->json('data.id');

    $this->getJson('/api/mobile/v1/account/addresses')->assertOk()->assertJsonCount(1, 'data');
    $this->postJson("/api/mobile/v1/account/addresses/{$id}/default-billing")->assertSuccessful();

    expect(Address::find($id)->is_default_billing)->toBeTrue();
});

test('a user can update their profile', function () {
    Sanctum::actingAs(User::factory()->create(['name' => 'Old Name']));

    $this->patchJson('/api/mobile/v1/account/profile', [
        'name' => 'New Name',
        'email' => 'new@example.com',
        'phone' => '9998887776',
    ])->assertOk()->assertJsonPath('data.name', 'New Name');
});

test('a user only sees their own orders and cannot view another users order', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $myOrder = Order::factory()->create(['user_id' => $me->id]);
    $theirOrder = Order::factory()->create(['user_id' => $other->id]);

    Sanctum::actingAs($me);

    $this->getJson('/api/mobile/v1/account/orders')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/mobile/v1/account/orders/'.$myOrder->ulid)->assertOk();
    $this->getJson('/api/mobile/v1/account/orders/'.$theirOrder->ulid)->assertForbidden();
});

test('a user can add to and view their wishlist', function () {
    Sanctum::actingAs(User::factory()->create());
    $product = Product::factory()->create();

    $this->postJson('/api/mobile/v1/account/wishlist/items', ['product_id' => $product->id])->assertCreated();
    $this->getJson('/api/mobile/v1/account/wishlist')->assertOk()->assertJsonCount(1, 'data');
});

test('the wallet endpoint returns a balance for the user', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/mobile/v1/wallet')
        ->assertOk()
        ->assertJsonStructure(['balance' => ['paise', 'formatted'], 'transactions']);
});

test('the newsletter subscribe endpoint accepts an email', function () {
    $this->postJson('/api/mobile/v1/newsletter/subscribe', ['email' => 'sub@example.com'])->assertSuccessful();

    $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'sub@example.com']);
});
