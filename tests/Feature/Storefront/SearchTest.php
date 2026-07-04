<?php

use App\Livewire\Storefront\Search;
use App\Livewire\Storefront\SearchResults;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('navbar search returns a product matching its name', function () {
    Product::factory()->create(['name' => 'Wireless Headphones', 'is_active' => true, 'status' => 'published']);
    Product::factory()->create(['name' => 'Ceramic Mug', 'is_active' => true, 'status' => 'published']);

    Livewire::test(Search::class)
        ->set('query', 'Wireless')
        ->assertSee('Wireless Headphones')
        ->assertDontSee('Ceramic Mug');
});

test('navbar search renders sensibly with no query typed', function () {
    Product::factory()->create(['name' => 'Wireless Headphones', 'is_active' => true, 'status' => 'published']);

    Livewire::test(Search::class)->assertOk()->assertDontSee('Wireless Headphones');
});

test('search results page returns a product matching its name', function () {
    Product::factory()->create(['name' => 'Wireless Headphones', 'is_active' => true, 'status' => 'published']);
    Product::factory()->create(['name' => 'Ceramic Mug', 'is_active' => true, 'status' => 'published']);

    Livewire::test(SearchResults::class, ['query' => 'Wireless'])
        ->assertOk()
        ->assertSee('Wireless Headphones')
        ->assertDontSee('Ceramic Mug');
});

test('inactive products are not returned by search', function () {
    Product::factory()->create(['name' => 'Discontinued Gadget', 'is_active' => false, 'status' => 'published']);

    Livewire::test(SearchResults::class, ['query' => 'Discontinued'])
        ->assertOk()
        ->assertDontSee('Discontinued Gadget');
});
