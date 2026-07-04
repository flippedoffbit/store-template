<?php

use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a matching active redirect fires and increments its hit counter', function () {
    $redirect = Redirect::factory()->create([
        'from_path' => 'old-page',
        'to_path' => '/pages/new-page',
        'status_code' => 301,
        'is_active' => true,
    ]);

    $response = $this->get('/old-page');

    $response->assertRedirect('/pages/new-page')->assertStatus(301);
    expect($redirect->fresh()->hits)->toBe(1);
});

test('an inactive redirect does not fire and the path still 404s', function () {
    Redirect::factory()->create(['from_path' => 'inactive-page', 'to_path' => '/pages/new-page', 'is_active' => false]);

    $this->get('/inactive-page')->assertNotFound();
});

test('an unmatched path still 404s normally', function () {
    $this->get('/this-path-does-not-exist')->assertNotFound();
});
