<?php

namespace App\Filament\Resources\Menus\RelationManagers;

use App\Enums\MenuItemLinkType;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    /**
     * A curated set of icons an admin can attach to a menu item, keyed by the
     * Blade-icon name the theme renders (see `theme::partials.menu`).
     */
    public const ICON_OPTIONS = [
        'heroicon-o-home' => 'Home',
        'heroicon-o-building-storefront' => 'Storefront',
        'heroicon-o-shopping-bag' => 'Shopping bag',
        'heroicon-o-tag' => 'Tag',
        'heroicon-o-sparkles' => 'Sparkles',
        'heroicon-o-fire' => 'Fire / hot',
        'heroicon-o-gift' => 'Gift',
        'heroicon-o-star' => 'Star',
        'heroicon-o-heart' => 'Heart',
        'heroicon-o-truck' => 'Shipping',
        'heroicon-o-phone' => 'Phone',
        'heroicon-o-envelope' => 'Email',
        'heroicon-o-map-pin' => 'Location',
        'heroicon-o-information-circle' => 'Info',
        'heroicon-o-question-mark-circle' => 'Help / FAQ',
        'heroicon-o-document-text' => 'Page / document',
        'heroicon-o-newspaper' => 'Blog / news',
        'heroicon-o-user' => 'Account',
    ];

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('parent_id')
                    ->label('Parent item')
                    ->relationship(
                        'parent',
                        'label',
                        fn (Builder $query) => $query->where('menu_id', $this->getOwnerRecord()->id),
                    )
                    ->searchable()
                    ->preload(),
                TextInput::make('label')
                    ->required(),
                Select::make('icon')
                    ->label('Icon (optional)')
                    ->options(self::ICON_OPTIONS)
                    ->searchable()
                    ->native(false)
                    ->placeholder('No icon'),
                Select::make('link_type')
                    ->options(MenuItemLinkType::class)
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('link_target', null)),

                // One `link_target` field per link type — only the one matching
                // the chosen type is visible, and hidden components are dropped
                // from the schema, so exactly one value is saved. Each needs a
                // distinct ->key() since they share the `link_target` name.
                TextInput::make('link_target')
                    ->key('link_target_url')
                    ->label('URL')
                    ->placeholder('https://example.com/path')
                    ->required()
                    ->visible(fn (Get $get) => $this->linkType($get) === MenuItemLinkType::Url),
                Select::make('link_target')
                    ->key('link_target_page')
                    ->label('Page')
                    ->options(fn () => Page::query()->orderBy('title')->pluck('title', 'slug')->all())
                    ->searchable()
                    ->native(false)
                    ->required()
                    ->visible(fn (Get $get) => $this->linkType($get) === MenuItemLinkType::Page),
                Select::make('link_target')
                    ->key('link_target_category')
                    ->label('Category')
                    ->options(fn () => Category::query()->orderBy('name')->pluck('name', 'slug')->all())
                    ->searchable()
                    ->native(false)
                    ->required()
                    ->visible(fn (Get $get) => $this->linkType($get) === MenuItemLinkType::Category),
                Select::make('link_target')
                    ->key('link_target_product')
                    ->label('Product')
                    ->searchable()
                    ->native(false)
                    ->required()
                    ->getSearchResultsUsing(fn (string $search) => Product::query()
                        ->where('name', 'like', "%{$search}%")
                        ->limit(50)
                        ->pluck('name', 'slug')
                        ->all())
                    ->getOptionLabelUsing(fn ($value) => Product::query()->where('slug', $value)->value('name'))
                    ->visible(fn (Get $get) => $this->linkType($get) === MenuItemLinkType::Product),

                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }

    /** Normalise the `link_type` form state (string or enum) to the enum. */
    private function linkType(Get $get): ?MenuItemLinkType
    {
        $value = $get('link_type');

        if ($value instanceof MenuItemLinkType) {
            return $value;
        }

        return is_string($value) ? MenuItemLinkType::tryFrom($value) : null;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->columns([
                IconColumn::make('icon')
                    ->label('')
                    ->icon(fn (?string $state): ?string => $state)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('label')
                    ->searchable(),
                TextColumn::make('parent.label')
                    ->label('Parent'),
                TextColumn::make('link_type')
                    ->badge(),
                TextColumn::make('link_target'),
                TextColumn::make('sort_order')
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
