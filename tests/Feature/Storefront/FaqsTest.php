<?php

use App\Livewire\Storefront\Faqs;
use App\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('faqs page lists active faqs and excludes inactive ones', function () {
    $active = Faq::factory()->create(['question' => 'Active question?', 'is_active' => true]);
    $inactive = Faq::factory()->create(['question' => 'Inactive question?', 'is_active' => false]);

    Livewire::test(Faqs::class)
        ->assertOk()
        ->assertSee('Active question?')
        ->assertDontSee('Inactive question?');
});
