<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

/**
 * Full-HTTP smoke pass over every admin page (not just Livewire component
 * tests) — the closest thing to "load it in a browser" available in this
 * environment: real routing, middleware, layout, navigation, and table
 * rendering against a fully seeded demo catalog. Routes are discovered from
 * the router itself (not a hardcoded list) so newly added resources/pages
 * are covered automatically.
 */
test('every admin index/custom page renders for an authenticated owner', function () {
    $this->seed();
    $user = User::where('email', 'admin@example.com')->first();
    $this->actingAs($user);

    $paths = collect(Route::getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'admin')
            && in_array('GET', $route->methods())
            && ! str_contains($route->uri(), '{')
            && $route->uri() !== 'admin/login')
        ->map(fn ($route) => $route->uri())
        ->unique()
        ->values();

    expect($paths)->not->toBeEmpty();

    $failures = [];

    foreach ($paths as $path) {
        $status = $this->get('/'.$path)->status();

        if ($status !== 200) {
            $failures[$path] = $status;
        }
    }

    expect($failures)->toBe([]);
});
