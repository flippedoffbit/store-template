<?php

namespace App\Filament\Resources\PageSections\Schemas;

use App\Enums\PageSectionType;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PageSectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('page')
                    ->required()
                    ->default('home')
                    ->helperText('Which storefront page this section belongs to, e.g. "home".'),
                Select::make('type')
                    ->options(PageSectionType::class)
                    ->live()
                    ->required(),
                TextInput::make('title'),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->helperText('Sections are also drag-reorderable from the list.'),
                DateTimePicker::make('starts_at'),
                DateTimePicker::make('ends_at'),

                ...self::typeSpecificFields(),
            ]);
    }

    /**
     * Each type gets its own uniquely-named `settings.*` fields, all sharing
     * the one `settings` JSON column. `dehydratedWhenHidden()` is required
     * on every group: without it, an inactive (hidden) group's "don't
     * dehydrate" behavior clobbers the *entire* `settings` key — not just
     * its own fields — wiping out whichever type's group actually is active.
     *
     * @return array<Group>
     */
    private static function typeSpecificFields(): array
    {
        return [
            Group::make([
                TextInput::make('settings.hero_heading')->label('Heading'),
                TextInput::make('settings.hero_subheading')->label('Subheading'),
                TextInput::make('settings.hero_image_path')->label('Image path'),
                TextInput::make('settings.hero_cta_label')->label('Call-to-action label'),
                TextInput::make('settings.hero_cta_url')->label('Call-to-action URL')->url(),
            ])->columnSpanFull()->dehydratedWhenHidden()->visible(fn (Get $get) => $get('type') === PageSectionType::Hero->value),

            Group::make([
                TextInput::make('settings.featured_heading')->label('Heading'),
                Select::make('settings.featured_product_ids')
                    ->label('Products')
                    ->multiple()
                    ->options(fn () => Product::query()->pluck('name', 'id'))
                    ->searchable(),
                TextInput::make('settings.featured_limit')->label('Limit')->numeric()->default(8),
            ])->columnSpanFull()->dehydratedWhenHidden()->visible(fn (Get $get) => $get('type') === PageSectionType::FeaturedProducts->value),

            Group::make([
                TextInput::make('settings.category_grid_heading')->label('Heading'),
                Select::make('settings.category_grid_category_ids')
                    ->label('Categories')
                    ->multiple()
                    ->options(fn () => Category::query()->pluck('name', 'id'))
                    ->searchable(),
                TextInput::make('settings.category_grid_columns')->label('Columns')->numeric()->default(4),
            ])->columnSpanFull()->dehydratedWhenHidden()->visible(fn (Get $get) => $get('type') === PageSectionType::CategoryGrid->value),

            Group::make([
                TextInput::make('settings.banner_image_path')->label('Image path'),
                TextInput::make('settings.banner_link_url')->label('Link URL')->url(),
                TextInput::make('settings.banner_heading')->label('Heading'),
            ])->columnSpanFull()->dehydratedWhenHidden()->visible(fn (Get $get) => $get('type') === PageSectionType::Banner->value),

            Group::make([
                TextInput::make('settings.testimonials_heading')->label('Heading'),
                TextInput::make('settings.testimonials_limit')->label('Limit')->numeric()->default(6),
            ])->columnSpanFull()->dehydratedWhenHidden()->visible(fn (Get $get) => $get('type') === PageSectionType::Testimonials->value),

            Group::make([
                TextInput::make('settings.newsletter_heading')->label('Heading'),
                TextInput::make('settings.newsletter_subheading')->label('Subheading'),
                TextInput::make('settings.newsletter_placeholder_text')->label('Input placeholder text'),
            ])->columnSpanFull()->dehydratedWhenHidden()->visible(fn (Get $get) => $get('type') === PageSectionType::Newsletter->value),
        ];
    }
}
