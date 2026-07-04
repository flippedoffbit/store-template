<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\CatalogVisibility;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Support\Money;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identity')
                    ->columns(2)
                    ->components([
                        Select::make('brand_id')
                            ->relationship('brand', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('product_type')
                            ->options(ProductType::class)
                            ->default('simple')
                            ->required(),
                        TextInput::make('name')
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('slug')
                            ->required(),
                        TextInput::make('sku')
                            ->label('SKU'),
                    ]),

                Section::make('Descriptions')
                    ->components([
                        Textarea::make('short_description')
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->columnSpanFull(),
                        Textarea::make('purchase_note')
                            ->columnSpanFull(),
                    ]),

                Section::make('Classification')
                    ->columns(3)
                    ->components([
                        Select::make('hsn_code_id')
                            ->label('HSN code')
                            ->relationship('hsnCode', 'code')
                            ->searchable()
                            ->preload(),
                        Select::make('tax_class_id')
                            ->relationship('taxClass', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('shipping_class_id')
                            ->relationship('shippingClass', 'name')
                            ->searchable()
                            ->preload(),
                    ]),

                Section::make('Status & visibility')
                    ->columns(2)
                    ->components([
                        Select::make('status')
                            ->options(ProductStatus::class)
                            ->default('draft')
                            ->required(),
                        Select::make('catalog_visibility')
                            ->options(CatalogVisibility::class)
                            ->default('visible')
                            ->required(),
                        DateTimePicker::make('published_at'),
                    ]),

                Section::make('Flags')
                    ->columns(3)
                    ->components([
                        Toggle::make('is_active')
                            ->required(),
                        Toggle::make('is_featured')
                            ->required(),
                        Toggle::make('is_virtual')
                            ->required(),
                        Toggle::make('is_downloadable')
                            ->required(),
                        Toggle::make('is_sold_individually')
                            ->required(),
                        Toggle::make('is_gift_card')
                            ->required(),
                    ]),

                Section::make('Shipping & order limits')
                    ->columns(3)
                    ->components([
                        TextInput::make('weight_grams')
                            ->numeric(),
                        TextInput::make('min_order_qty')
                            ->numeric(),
                        TextInput::make('max_order_qty')
                            ->numeric(),
                    ]),

                Section::make('External / grouped product')
                    ->columns(2)
                    ->description('Only relevant for "external" product types linking out to another site.')
                    ->components([
                        TextInput::make('external_url')
                            ->url(),
                        TextInput::make('button_text'),
                    ]),

                Section::make('Pricing (read-only)')
                    ->description('These are denormalized caches maintained automatically by the catalog pricing service from variant prices — edit variant prices instead.')
                    ->columns(2)
                    ->components([
                        TextInput::make('min_price_paise')
                            ->label('Min price (₹)')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state),
                        TextInput::make('max_price_paise')
                            ->label('Max price (₹)')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->toRupeesString() : $state),
                        Select::make('default_variant_id')
                            ->label('Default variant')
                            ->relationship(
                                'defaultVariant',
                                'sku',
                                modifyQueryUsing: fn (Builder $query, $record) => $record
                                    ? $query->where('product_id', $record->id)
                                    : $query->whereRaw('1 = 0'),
                            )
                            ->searchable()
                            ->preload()
                            ->hiddenOn('create'),
                        TextInput::make('rating_avg')
                            ->label('Rating average')
                            ->disabled()
                            ->dehydrated(false)
                            ->numeric()
                            ->default(0),
                        TextInput::make('rating_count')
                            ->disabled()
                            ->dehydrated(false)
                            ->numeric()
                            ->default(0),
                    ]),

                Section::make('SEO & search')
                    ->columns(2)
                    ->components([
                        TextInput::make('meta_title')
                            ->columnSpanFull(),
                        TextInput::make('meta_description')
                            ->columnSpanFull(),
                        FileUpload::make('og_image_path')
                            ->image()
                            ->columnSpanFull(),
                        TagsInput::make('search_synonyms')
                            ->helperText('Alternate search terms.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
