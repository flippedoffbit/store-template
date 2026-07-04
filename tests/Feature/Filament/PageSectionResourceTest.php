<?php

use App\Filament\Resources\PageSections\Pages\CreatePageSection;
use App\Filament\Resources\PageSections\Pages\ListPageSections;
use App\Models\PageSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function ownerUser(): User
{
    $user = User::factory()->create();
    Role::findOrCreate('owner', 'web');
    $user->assignRole('owner');

    return $user;
}

test('a page section can be created with type-specific settings', function () {
    $this->actingAs(ownerUser());

    Livewire::test(CreatePageSection::class)
        ->fillForm([
            'page' => 'home',
            'type' => 'hero',
            'title' => 'Homepage hero',
            'is_active' => true,
            'sort_order' => 0,
            'settings' => ['hero_heading' => 'Big Sale', 'hero_cta_label' => 'Shop Now', 'hero_cta_url' => 'https://example.com'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(PageSection::first()->settings)->toBe([
        'hero_heading' => 'Big Sale',
        'hero_subheading' => null,
        'hero_image_path' => null,
        'hero_cta_label' => 'Shop Now',
        'hero_cta_url' => 'https://example.com',
        'featured_heading' => null,
        'featured_product_ids' => [],
        'featured_limit' => 8,
        'category_grid_heading' => null,
        'category_grid_category_ids' => [],
        'category_grid_columns' => 4,
        'banner_image_path' => null,
        'banner_link_url' => null,
        'banner_heading' => null,
        'testimonials_heading' => null,
        'testimonials_limit' => 6,
        'newsletter_heading' => null,
        'newsletter_subheading' => null,
        'newsletter_placeholder_text' => null,
    ]);
});

test('page sections reorder via drag-and-drop updates sort_order', function () {
    $this->actingAs(ownerUser());

    $a = PageSection::factory()->create(['sort_order' => 0]);
    $b = PageSection::factory()->create(['sort_order' => 1]);

    Livewire::test(ListPageSections::class)->call('reorderTable', [$b->id, $a->id]);

    expect($b->fresh()->sort_order)->toBeLessThan($a->fresh()->sort_order);
});
