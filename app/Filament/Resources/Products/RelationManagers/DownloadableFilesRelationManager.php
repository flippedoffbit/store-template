<?php

namespace App\Filament\Resources\Products\RelationManagers;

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
use Illuminate\Database\Eloquent\Builder;

class DownloadableFilesRelationManager extends RelationManager
{
    protected static string $relationship = 'downloadableFiles';

    protected static ?string $recordTitleAttribute = 'name';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                Select::make('product_variant_id')
                    ->label('Variant (optional)')
                    ->relationship(
                        'productVariant',
                        'sku',
                        modifyQueryUsing: fn (Builder $query) => $query->where('product_id', $this->getOwnerRecord()->id),
                    )
                    ->searchable()
                    ->preload(),
                TextInput::make('disk')
                    ->required()
                    ->default('local'),
                TextInput::make('path')
                    ->required(),
                TextInput::make('download_limit')
                    ->numeric(),
                TextInput::make('expiry_days')
                    ->numeric(),
                TextInput::make('file_hash')
                    ->label('File hash'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('productVariant.sku')
                    ->label('Variant')
                    ->searchable(),
                TextColumn::make('disk'),
                TextColumn::make('path')
                    ->searchable(),
                TextColumn::make('download_limit')
                    ->numeric(),
                TextColumn::make('expiry_days')
                    ->numeric(),
            ])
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
