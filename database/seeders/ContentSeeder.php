<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Faq;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        Page::factory()->create(['title' => 'About Us', 'slug' => 'about-us']);
        Page::factory()->create(['title' => 'Contact Us', 'slug' => 'contact-us']);

        Faq::factory(6)->create();
        Testimonial::factory(4)->create();
        Banner::factory(3)->create();

        // Settings keys are type-prefixed to match the Filament PageSectionForm
        // contract (app/Filament/Resources/PageSections/Schemas/PageSectionForm.php) —
        // see THEME_GUIDE.md for the full per-type key list.
        PageSection::create([
            'page' => 'home', 'type' => 'hero', 'title' => 'Big Season Sale', 'is_active' => true, 'sort_order' => 0,
            'settings' => [
                'hero_heading' => 'Big Season Sale',
                'hero_subheading' => 'Up to 50% off across every category',
                'hero_cta_label' => 'Shop Now',
                'hero_cta_url' => '/products',
            ],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'featured_products', 'title' => 'Featured Products', 'is_active' => true, 'sort_order' => 1,
            'settings' => ['featured_heading' => 'Featured Products', 'featured_limit' => 8],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'category_grid', 'title' => 'Shop by Category', 'is_active' => true, 'sort_order' => 2,
            'settings' => ['category_grid_heading' => 'Shop by Category', 'category_grid_columns' => 4],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'testimonials', 'title' => 'What our customers say', 'is_active' => true, 'sort_order' => 3,
            'settings' => ['testimonials_heading' => 'What our customers say', 'testimonials_limit' => 6],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'newsletter', 'title' => 'Stay in the loop', 'is_active' => true, 'sort_order' => 4,
            'settings' => [
                'newsletter_heading' => 'Stay in the loop',
                'newsletter_subheading' => 'Get the latest deals in your inbox',
                'newsletter_placeholder_text' => 'you@example.com',
            ],
        ]);

        $header = Menu::create(['name' => 'Header Menu', 'location' => 'header']);
        MenuItem::create(['menu_id' => $header->id, 'label' => 'Home', 'link_type' => 'url', 'link_target' => '/', 'sort_order' => 0]);
        MenuItem::create(['menu_id' => $header->id, 'label' => 'Shop', 'link_type' => 'url', 'link_target' => '/products', 'sort_order' => 1]);
        MenuItem::create(['menu_id' => $header->id, 'label' => 'About Us', 'link_type' => 'page', 'link_target' => 'about-us', 'sort_order' => 2]);
        MenuItem::create(['menu_id' => $header->id, 'label' => 'Contact', 'link_type' => 'page', 'link_target' => 'contact-us', 'sort_order' => 3]);

        $footer = Menu::create(['name' => 'Footer Menu', 'location' => 'footer']);
        MenuItem::create(['menu_id' => $footer->id, 'label' => 'About Us', 'link_type' => 'page', 'link_target' => 'about-us', 'sort_order' => 0]);
        MenuItem::create(['menu_id' => $footer->id, 'label' => 'Contact', 'link_type' => 'page', 'link_target' => 'contact-us', 'sort_order' => 1]);
        MenuItem::create(['menu_id' => $footer->id, 'label' => 'FAQs', 'link_type' => 'url', 'link_target' => '/faqs', 'sort_order' => 2]);
    }
}
