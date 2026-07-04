<?php

use App\Models\ApiCredential;
use App\Models\Order;
use Database\Factories\ApiCredentialFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function apiCredentialAuthHeaders(ApiCredential $credential): array
{
    return ['Authorization' => 'Bearer '.$credential->key_id.'.'.ApiCredentialFactory::PLAINTEXT_SECRET];
}

test('a credential can list only its own user\'s orders', function () {
    $credential = ApiCredential::factory()->create();
    $ownOrder = Order::factory()->create(['user_id' => $credential->user_id]);
    Order::factory()->create(); // belongs to a different user

    $response = $this->withHeaders(apiCredentialAuthHeaders($credential))->getJson('/api/v1/orders');

    $response->assertSuccessful();
    $ids = collect($response->json('data'))->pluck('id');
    expect($ids)->toContain($ownOrder->id)->toHaveCount(1);
});

test('a credential can view its own order by ulid', function () {
    $credential = ApiCredential::factory()->create();
    $order = Order::factory()->create(['user_id' => $credential->user_id]);

    $response = $this->withHeaders(apiCredentialAuthHeaders($credential))->getJson('/api/v1/orders/'.$order->ulid);

    $response->assertSuccessful()->assertJsonPath('data.id', $order->id);
});

test('a credential cannot view another user\'s order', function () {
    $credential = ApiCredential::factory()->create();
    $otherOrder = Order::factory()->create();

    $this->withHeaders(apiCredentialAuthHeaders($credential))->getJson('/api/v1/orders/'.$otherOrder->ulid)->assertForbidden();
});
