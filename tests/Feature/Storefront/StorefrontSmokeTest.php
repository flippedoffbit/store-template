<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Full-HTTP smoke pass over every public/guest storefront page against the
 * fully seeded demo catalog — mirrors
 * tests/Feature/Filament/AdminPanelSmokeTest.php's role for the admin panel.
 * A redirect (e.g. Checkout bouncing an empty cart to /cart) is an
 * acceptable outcome here, only a 4xx/5xx counts as a failure.
 */
test('every guest-accessible storefront page renders without a server error', function () {
    $this->seed();

    $paths = [
        '/', '/search', '/faqs', '/cart', '/checkout',
        '/login', '/register', '/forgot-password',
    ];

    $category = Category::query()->whereNotNull('slug')->first();
    $product = Product::query()->where('is_active', true)->whereNotNull('slug')->first();
    $page = Page::query()->whereNotNull('slug')->first();

    if ($category) {
        $paths[] = "/c/{$category->slug}";
    }
    if ($product) {
        $paths[] = "/p/{$product->slug}";
    }
    if ($page) {
        $paths[] = "/pages/{$page->slug}";
    }

    $failures = [];

    foreach ($paths as $path) {
        $status = $this->get($path)->status();

        if ($status >= 400) {
            $failures[$path] = $status;
        }
    }

    expect($failures)->toBe([]);
});

test('every account page renders for an authenticated user without a server error', function () {
    $this->seed();
    $user = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $user->id]);
    $this->actingAs($user);

    $paths = [
        '/account', '/account/orders', '/account/profile', '/account/addresses', '/account/wishlist',
        "/account/orders/{$order->ulid}",
        "/orders/{$order->ulid}/confirmation",
    ];

    $failures = [];

    foreach ($paths as $path) {
        $status = $this->get($path)->status();

        if ($status >= 400) {
            $failures[$path] = $status;
        }
    }

    expect($failures)->toBe([]);
});
