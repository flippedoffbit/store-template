<?php

use App\Enums\ProductStatus;
use App\Models\ApiCredential;
use App\Models\Product;
use Database\Factories\ApiCredentialFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function apiCredentialHeaders(ApiCredential $credential): array
{
    return ['Authorization' => 'Bearer '.$credential->key_id.'.'.ApiCredentialFactory::PLAINTEXT_SECRET];
}

test('a published product is visible via the API with a valid credential', function () {
    $credential = ApiCredential::factory()->create();
    $product = Product::factory()->create(['is_active' => true, 'status' => ProductStatus::Published]);

    $response = $this->withHeaders(apiCredentialHeaders($credential))->getJson('/api/v1/products/'.$product->slug);

    $response->assertSuccessful()->assertJsonPath('data.id', $product->id);
});

test('an unpublished product 404s via the API', function () {
    $credential = ApiCredential::factory()->create();
    $product = Product::factory()->create(['is_active' => true, 'status' => ProductStatus::Draft]);

    $this->withHeaders(apiCredentialHeaders($credential))->getJson('/api/v1/products/'.$product->slug)->assertNotFound();
});

test('a request with no bearer token is rejected', function () {
    $this->getJson('/api/v1/products')->assertUnauthorized();
});

test('a request with an invalid secret is rejected', function () {
    $credential = ApiCredential::factory()->create();

    $this->withHeaders(['Authorization' => 'Bearer '.$credential->key_id.'.wrong-secret'])
        ->getJson('/api/v1/products')
        ->assertUnauthorized();
});

test('a revoked credential is rejected', function () {
    $credential = ApiCredential::factory()->create(['revoked_at' => now()]);

    $this->withHeaders(apiCredentialHeaders($credential))->getJson('/api/v1/products')->assertUnauthorized();
});

test('the product list only includes published, active products', function () {
    $credential = ApiCredential::factory()->create();
    Product::factory()->create(['is_active' => true, 'status' => ProductStatus::Published]);
    Product::factory()->create(['is_active' => false, 'status' => ProductStatus::Published]);
    Product::factory()->create(['is_active' => true, 'status' => ProductStatus::Draft]);

    $response = $this->withHeaders(apiCredentialHeaders($credential))->getJson('/api/v1/products');

    $response->assertSuccessful();
    expect($response->json('data'))->toHaveCount(1);
});
