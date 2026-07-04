<?php

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a product page renders canonical, OG, and JSON-LD tags', function () {
    $product = Product::factory()->create(['meta_description' => 'A great product.']);

    $response = $this->get(route('product.show', $product));

    $response->assertSuccessful()
        ->assertSee('rel="canonical"', false)
        ->assertSee('og:title', false)
        ->assertSee('application/ld+json', false)
        ->assertSee('schema.org', false);
});

test('sitemap.xml is reachable and well-formed', function () {
    Product::factory()->create(['is_active' => true, 'status' => 'published']);

    $response = $this->get('/sitemap.xml');

    $response->assertSuccessful();
    expect($response->headers->get('Content-Type'))->toContain('application/xml');
    expect($response->getContent())->toContain('<urlset');
});

test('robots.txt is reachable and references the sitemap', function () {
    $response = $this->get('/robots.txt');

    $response->assertSuccessful();
    expect($response->getContent())->toContain('Sitemap:');
});
