<?php

use App\Livewire\Storefront\PageShow;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a published page renders successfully', function () {
    $page = Page::factory()->create(['status' => 'published', 'title' => 'About Us']);

    Livewire::test(PageShow::class, ['page' => $page])
        ->assertOk()
        ->assertSee('About Us');
});

test('a draft page 404s', function () {
    $page = Page::factory()->create(['status' => 'draft']);

    Livewire::test(PageShow::class, ['page' => $page])
        ->assertNotFound();
});
