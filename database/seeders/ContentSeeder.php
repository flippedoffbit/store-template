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

        PageSection::create([
            'page' => 'home', 'type' => 'hero', 'title' => 'Big Season Sale', 'is_active' => true, 'sort_order' => 0,
            'settings' => ['cta_label' => 'Shop Now', 'cta_url' => '/products'],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'featured_products', 'title' => 'Featured Products', 'is_active' => true, 'sort_order' => 1,
            'settings' => ['limit' => 8],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'category_grid', 'title' => 'Shop by Category', 'is_active' => true, 'sort_order' => 2,
            'settings' => [],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'testimonials', 'title' => 'What our customers say', 'is_active' => true, 'sort_order' => 3,
            'settings' => [],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'newsletter', 'title' => 'Stay in the loop', 'is_active' => true, 'sort_order' => 4,
            'settings' => [],
        ]);

        $menu = Menu::create(['name' => 'Header Menu', 'location' => 'header']);
        MenuItem::create(['menu_id' => $menu->id, 'label' => 'Home', 'link_type' => 'url', 'link_target' => '/', 'sort_order' => 0]);
        MenuItem::create(['menu_id' => $menu->id, 'label' => 'Shop', 'link_type' => 'url', 'link_target' => '/products', 'sort_order' => 1]);
        MenuItem::create(['menu_id' => $menu->id, 'label' => 'About Us', 'link_type' => 'page', 'link_target' => 'about-us', 'sort_order' => 2]);
        MenuItem::create(['menu_id' => $menu->id, 'label' => 'Contact', 'link_type' => 'page', 'link_target' => 'contact-us', 'sort_order' => 3]);
    }
}
