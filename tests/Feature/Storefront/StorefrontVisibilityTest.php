<?php

use App\Livewire\Storefront\CategoryShow;
use App\Livewire\Storefront\SearchResults;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/**
 * Guards the storefront's product-listing/search "class" of bug: surfaces that
 * silently show the wrong products because a scope (catalog visibility,
 * published/active) or hierarchy (category descendants) isn't applied.
 */
function product(array $attrs = [], ?Category $category = null): Product
{
    $p = Product::factory()->create(array_merge([
        'is_active' => true,
        'status' => 'published',
        'catalog_visibility' => 'visible',
    ], $attrs));

    $category?->products()->attach($p->id);

    return $p;
}

// ---------------------------------------------------------------------------
// Scopes (the shared source of truth)
// ---------------------------------------------------------------------------
test('visibleInCatalog includes visible + catalog_only and nothing else', function () {
    $visible = product(['catalog_visibility' => 'visible']);
    $catalog = product(['catalog_visibility' => 'catalog_only']);
    $searchOnly = product(['catalog_visibility' => 'search_only']);
    $hidden = product(['catalog_visibility' => 'hidden']);
    $draft = product(['status' => 'draft']);
    $inactive = product(['is_active' => false]);

    $ids = Product::query()->visibleInCatalog()->pluck('id');

    expect($ids)->toContain($visible->id)->toContain($catalog->id)
        ->not->toContain($searchOnly->id)
        ->not->toContain($hidden->id)
        ->not->toContain($draft->id)
        ->not->toContain($inactive->id);
});

test('visibleInSearch includes visible + search_only and nothing else', function () {
    $visible = product(['catalog_visibility' => 'visible']);
    $searchOnly = product(['catalog_visibility' => 'search_only']);
    $catalog = product(['catalog_visibility' => 'catalog_only']);
    $hidden = product(['catalog_visibility' => 'hidden']);
    $draft = product(['status' => 'draft']);
    $inactive = product(['is_active' => false]);

    $ids = Product::query()->visibleInSearch()->pluck('id');

    expect($ids)->toContain($visible->id)->toContain($searchOnly->id)
        ->not->toContain($catalog->id)
        ->not->toContain($hidden->id)
        ->not->toContain($draft->id)
        ->not->toContain($inactive->id);
});

// ---------------------------------------------------------------------------
// Category listing
// ---------------------------------------------------------------------------
test('category listing shows only catalog-visible, published products', function () {
    $cat = Category::factory()->create(['is_active' => true]);
    product(['name' => 'Shown Visible One'], $cat);
    product(['name' => 'Shown Catalog One', 'catalog_visibility' => 'catalog_only'], $cat);
    product(['name' => 'Excluded Searchonly', 'catalog_visibility' => 'search_only'], $cat);
    product(['name' => 'Excluded Hiddenone', 'catalog_visibility' => 'hidden'], $cat);
    product(['name' => 'Excluded Draftone', 'status' => 'draft'], $cat);
    product(['name' => 'Excluded Inactiveone', 'is_active' => false], $cat);

    Livewire::test(CategoryShow::class, ['category' => $cat])
        ->assertSee('Shown Visible One')
        ->assertSee('Shown Catalog One')
        ->assertDontSee('Excluded Searchonly')
        ->assertDontSee('Excluded Hiddenone')
        ->assertDontSee('Excluded Draftone')
        ->assertDontSee('Excluded Inactiveone');
});

test('a department page includes products from its sub-categories', function () {
    $parent = Category::factory()->create(['is_active' => true]);
    $child = Category::factory()->create(['parent_id' => $parent->id, 'is_active' => true]);
    Category::rebuildTree();

    product(['name' => 'Child Category Product'], $child);

    Livewire::test(CategoryShow::class, ['category' => $parent->fresh()])
        ->assertSee('Child Category Product');
});

// ---------------------------------------------------------------------------
// Search + "Shop all"
// ---------------------------------------------------------------------------
test('search returns visible + search_only, excludes catalog_only + hidden', function () {
    product(['name' => 'Zephyr Visible Item']);
    product(['name' => 'Zephyr Searchonly Item', 'catalog_visibility' => 'search_only']);
    product(['name' => 'Zephyr Catalogonly Item', 'catalog_visibility' => 'catalog_only']);
    product(['name' => 'Zephyr Hidden Item', 'catalog_visibility' => 'hidden']);

    Livewire::test(SearchResults::class, ['query' => 'Zephyr'])
        ->assertSee('Zephyr Visible Item')
        ->assertSee('Zephyr Searchonly Item')
        ->assertDontSee('Zephyr Catalogonly Item')
        ->assertDontSee('Zephyr Hidden Item');
});

test('shop all (empty query) shows catalog-visible, excludes search_only + hidden', function () {
    product(['name' => 'Shopall Visible Tile']);
    product(['name' => 'Shopall Catalogonly Tile', 'catalog_visibility' => 'catalog_only']);
    product(['name' => 'Shopall Searchonly Tile', 'catalog_visibility' => 'search_only']);
    product(['name' => 'Shopall Hidden Tile', 'catalog_visibility' => 'hidden']);

    Livewire::test(SearchResults::class, ['query' => ''])
        ->assertSee('Shopall Visible Tile')
        ->assertSee('Shopall Catalogonly Tile')
        ->assertDontSee('Shopall Searchonly Tile')
        ->assertDontSee('Shopall Hidden Tile');
});

// ---------------------------------------------------------------------------
// Product detail page must not leak drafts / inactive
// ---------------------------------------------------------------------------
test('product page 404s for draft and inactive products', function () {
    $draft = product(['status' => 'draft']);
    $inactive = product(['is_active' => false]);

    $this->get("/p/{$draft->slug}")->assertNotFound();
    $this->get("/p/{$inactive->slug}")->assertNotFound();
});

test('product page renders for published products, including hidden ones by direct URL', function () {
    $visible = product(['catalog_visibility' => 'visible']);
    $hidden = product(['catalog_visibility' => 'hidden']);

    $this->get("/p/{$visible->slug}")->assertOk();
    $this->get("/p/{$hidden->slug}")->assertOk();
});

test('related products exclude hidden and draft products', function () {
    $main = product(['name' => 'Main Product Page']);
    $visible = product(['name' => 'Related Visible Item']);
    $hidden = product(['name' => 'Related Hidden Item', 'catalog_visibility' => 'hidden']);
    $draft = product(['name' => 'Related Draft Item', 'status' => 'draft']);

    foreach ([$visible, $hidden, $draft] as $i => $related) {
        $main->relatedProducts()->attach($related->id, ['type' => 'related', 'sort_order' => $i]);
    }

    $this->get("/p/{$main->slug}")
        ->assertOk()
        ->assertSee('Related Visible Item')
        ->assertDontSee('Related Hidden Item')
        ->assertDontSee('Related Draft Item');
});
