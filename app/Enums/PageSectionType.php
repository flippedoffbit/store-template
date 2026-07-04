<?php

namespace App\Enums;

enum PageSectionType: string
{
    case Hero = 'hero';
    case FeaturedProducts = 'featured_products';
    case CategoryGrid = 'category_grid';
    case Banner = 'banner';
    case Testimonials = 'testimonials';
    case Newsletter = 'newsletter';
}
