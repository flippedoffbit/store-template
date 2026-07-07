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

/**
 * Curated storefront content for the clothing & lifestyle demo — pages, FAQs,
 * testimonials, banners, the homepage section layout and navigation menus.
 * Faker-free so the storefront reads the same every time.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->pages();
        $this->faqs();
        $this->testimonials();
        $this->banners();
        $this->homeSections();
        $this->menus();
    }

    private function pages(): void
    {
        $pages = [
            'about-us' => ['About Us', '<p>We started Loom &amp; Co. with a simple idea: well-made clothing and lifestyle pieces that earn their place in your wardrobe and your home. We work with a small group of makers, favour natural materials, and design for longevity over trend.</p><p>Everything we sell is something we would wear, use and recommend ourselves.</p>'],
            'contact-us' => ['Contact Us', '<p>Questions about an order, a size, or a product? Our team replies within one business day.</p><p>Email <a href="mailto:hello@loomandco.test">hello@loomandco.test</a> or call +91 90000 00000, Mon–Sat, 10am–7pm IST.</p>'],
            'shipping-returns' => ['Shipping &amp; Returns', '<p>We offer free standard delivery on orders over ₹3,000 across India, and a flat ₹79 otherwise. Most orders ship within 24 hours and arrive in 3–6 business days.</p><p>Not quite right? Return any unworn item with tags within 30 days for a full refund or exchange.</p>'],
            'size-guide' => ['Size Guide', '<p>Our apparel runs true to size. For a relaxed fit, size up. Measurements are on each product page.</p><p>Footwear is listed in UK sizing. If you are between sizes, we recommend the larger size.</p>'],
        ];

        foreach ($pages as $slug => [$title, $content]) {
            Page::create([
                'title' => $title,
                'slug' => $slug,
                'content' => $content,
                'status' => 'published',
                'published_at' => now(),
                'meta_title' => $title,
                'meta_description' => strip_tags($content),
            ]);
        }
    }

    private function faqs(): void
    {
        $faqs = [
            ['How long does delivery take?', 'Most orders ship within 24 hours and arrive in 3–6 business days. You will get tracking by email as soon as it is on its way.', 'Shipping'],
            ['Do you offer free shipping?', 'Yes — standard delivery is free on all orders over ₹3,000. Below that it is a flat ₹79.', 'Shipping'],
            ['What is your returns policy?', 'Return any unworn item with its tags within 30 days for a full refund or exchange. Returns are free.', 'Returns'],
            ['How do I find my size?', 'Every product page has measurements, and our Size Guide covers apparel and footwear. Our apparel runs true to size.', 'Sizing'],
            ['How should I care for my pieces?', 'Care instructions are on each product and the label. As a rule, cold wash and lay flat to dry keeps natural fabrics looking their best.', 'Product'],
            ['Can I change or cancel my order?', 'If your order has not shipped, email us and we will amend or cancel it. Once shipped, our easy returns have you covered.', 'Orders'],
        ];

        foreach ($faqs as $i => [$q, $a, $cat]) {
            Faq::create([
                'question' => $q,
                'answer' => $a,
                'category' => $cat,
                'sort_order' => $i,
                'is_active' => true,
            ]);
        }
    }

    private function testimonials(): void
    {
        $items = [
            ['Aditi R.', 'Verified buyer', 'The linen dress is even nicer in person — beautiful fabric and a lovely fit. Shipping was quick too.', 5],
            ['Karan M.', 'Verified buyer', 'Best oxford shirt I own. Washes well and the collar holds its shape. Buying another colour.', 5],
            ['Sneha P.', 'Verified buyer', 'Ordered the leather tote for work and it has become my everyday bag. Feels like it will last years.', 5],
            ['Rahul V.', 'Verified buyer', 'Great sneakers, true to size, and the returns process was painless when I needed a swap.', 4],
        ];

        foreach ($items as $i => [$author, $role, $body, $rating]) {
            Testimonial::create([
                'author' => $author,
                'role' => $role,
                'body' => $body,
                'rating' => $rating,
                'avatar_path' => 'testimonials/avatar-'.($i + 1).'.jpg',
                'is_active' => true,
                'sort_order' => $i,
            ]);
        }
    }

    private function banners(): void
    {
        Banner::create([
            'title' => 'New Season Knitwear',
            'image_path' => 'banners/banner-1.jpg',
            'link_url' => '/c/knitwear',
            'position' => 'home_top',
            'is_active' => true,
        ]);

        Banner::create([
            'title' => 'The Everyday Edit',
            'image_path' => 'banners/banner-2.jpg',
            'link_url' => '/c/tops-tees',
            'position' => 'home_secondary',
            'is_active' => true,
        ]);
    }

    private function homeSections(): void
    {
        PageSection::create([
            'page' => 'home', 'type' => 'hero', 'title' => 'New Season', 'is_active' => true, 'sort_order' => 0,
            'settings' => [
                'hero_heading' => 'Made to be worn on repeat',
                'hero_subheading' => 'Considered clothing & lifestyle pieces in natural materials.',
                'hero_cta_label' => 'Shop New In',
                'hero_cta_url' => '/search',
                'hero_image_path' => 'sections/hero.jpg',
            ],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'category_grid', 'title' => 'Shop by Category', 'is_active' => true, 'sort_order' => 1,
            'settings' => ['category_grid_heading' => 'Shop by Category', 'category_grid_columns' => 5],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'featured_products', 'title' => 'Featured', 'is_active' => true, 'sort_order' => 2,
            'settings' => ['featured_heading' => 'This Week’s Favourites', 'featured_limit' => 8],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'testimonials', 'title' => 'Loved by our customers', 'is_active' => true, 'sort_order' => 3,
            'settings' => ['testimonials_heading' => 'Loved by our customers', 'testimonials_limit' => 4],
        ]);
        PageSection::create([
            'page' => 'home', 'type' => 'newsletter', 'title' => 'Join the list', 'is_active' => true, 'sort_order' => 4,
            'settings' => [
                'newsletter_heading' => 'Join the list',
                'newsletter_subheading' => 'Early access to new arrivals and members-only offers.',
                'newsletter_placeholder_text' => 'you@example.com',
            ],
        ]);
    }

    private function menus(): void
    {
        $header = Menu::create(['name' => 'Header Menu', 'location' => 'header']);
        foreach ([
            ['Women', '/c/women'],
            ['Men', '/c/men'],
            ['Footwear', '/c/footwear'],
            ['Accessories', '/c/accessories'],
            ['Home & Living', '/c/home-living'],
            ['Shop All', '/search'],
        ] as $i => [$label, $target]) {
            MenuItem::create(['menu_id' => $header->id, 'label' => $label, 'link_type' => 'url', 'link_target' => $target, 'sort_order' => $i]);
        }

        $footer = Menu::create(['name' => 'Footer Menu', 'location' => 'footer']);
        foreach ([
            ['About Us', 'page', 'about-us'],
            ['Contact', 'page', 'contact-us'],
            ['Shipping & Returns', 'page', 'shipping-returns'],
            ['Size Guide', 'page', 'size-guide'],
            ['FAQs', 'url', '/faqs'],
        ] as $i => [$label, $type, $target]) {
            MenuItem::create(['menu_id' => $footer->id, 'label' => $label, 'link_type' => $type, 'link_target' => $target, 'sort_order' => $i]);
        }
    }
}
