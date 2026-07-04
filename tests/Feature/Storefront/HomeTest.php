<?php

use App\Enums\PageSectionType;
use App\Livewire\Storefront\Home;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\PageSection;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('home page renders all active homepage sections without error', function () {
    Product::factory()->create(['name' => 'Featured Fallback Product']);
    Category::factory()->create(['name' => 'Fallback Category', 'parent_id' => null]);
    Testimonial::factory()->create(['author' => 'Happy Customer', 'is_active' => true]);

    PageSection::create([
        'page' => 'home', 'type' => PageSectionType::Hero, 'title' => 'Hero', 'is_active' => true, 'sort_order' => 0,
        'settings' => ['hero_heading' => 'Big Season Sale', 'hero_subheading' => 'Up to 50% off'],
    ]);
    PageSection::create([
        'page' => 'home', 'type' => PageSectionType::FeaturedProducts, 'title' => 'Featured', 'is_active' => true, 'sort_order' => 1,
        'settings' => ['featured_heading' => 'Featured Products', 'featured_limit' => 8, 'featured_product_ids' => []],
    ]);
    PageSection::create([
        'page' => 'home', 'type' => PageSectionType::CategoryGrid, 'title' => 'Categories', 'is_active' => true, 'sort_order' => 2,
        'settings' => ['category_grid_heading' => 'Shop by Category', 'category_grid_columns' => 4, 'category_grid_category_ids' => []],
    ]);
    PageSection::create([
        'page' => 'home', 'type' => PageSectionType::Banner, 'title' => 'Banner', 'is_active' => true, 'sort_order' => 3,
        'settings' => ['banner_heading' => 'Big Banner Sale'],
    ]);
    PageSection::create([
        'page' => 'home', 'type' => PageSectionType::Testimonials, 'title' => 'Testimonials', 'is_active' => true, 'sort_order' => 4,
        'settings' => ['testimonials_heading' => 'What our customers say', 'testimonials_limit' => 6],
    ]);
    PageSection::create([
        'page' => 'home', 'type' => PageSectionType::Newsletter, 'title' => 'Newsletter', 'is_active' => true, 'sort_order' => 5,
        'settings' => ['newsletter_heading' => 'Stay in the loop', 'newsletter_subheading' => 'Get the latest deals'],
    ]);

    // An inactive section, and one for another page, should never render.
    PageSection::create([
        'page' => 'home', 'type' => PageSectionType::Hero, 'title' => 'Inactive', 'is_active' => false, 'sort_order' => 6,
        'settings' => ['hero_heading' => 'Should Not Appear'],
    ]);
    PageSection::create([
        'page' => 'checkout', 'type' => PageSectionType::Hero, 'title' => 'Other page', 'is_active' => true, 'sort_order' => 0,
        'settings' => ['hero_heading' => 'Should Also Not Appear'],
    ]);

    Livewire::test(Home::class)
        ->assertOk()
        ->assertSee('Big Season Sale')
        ->assertSee('Featured Fallback Product')
        ->assertSee('Fallback Category')
        ->assertSee('Big Banner Sale')
        ->assertSee('Happy Customer')
        ->assertSee('Stay in the loop')
        ->assertDontSee('Should Not Appear')
        ->assertDontSee('Should Also Not Appear');
});

test('newsletter signup creates a subscriber', function () {
    PageSection::create([
        'page' => 'home', 'type' => PageSectionType::Newsletter, 'title' => 'Newsletter', 'is_active' => true, 'sort_order' => 0,
        'settings' => ['newsletter_heading' => 'Stay in the loop'],
    ]);

    Livewire::test(Home::class)
        ->set('newsletterEmail', 'shopper@example.com')
        ->call('subscribeToNewsletter')
        ->assertHasNoErrors();

    expect(NewsletterSubscriber::where('email', 'shopper@example.com')->exists())->toBeTrue();
});
