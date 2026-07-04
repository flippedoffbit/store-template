<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\ProductRelationType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Manages Product::productRelations() (related/cross-sell/up-sell links stored
 * directly on the product_relations table, as distinct from the
 * relatedProducts() belongs-to-many pivot accessor on the same table).
 */
class ProductRelationsRelationManager extends RelationManager
{
    protected static string $relationship = 'productRelations';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('related_product_id')
                    ->label('Related product')
                    ->relationship('relatedProduct', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('type')
                    ->options(ProductRelationType::class)
                    ->required(),
                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('relatedProduct.name')
                    ->label('Related product')
                    ->searchable(),
                TextColumn::make('type')
                    ->badge(),
                TextColumn::make('sort_order')
                    ->numeric()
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
