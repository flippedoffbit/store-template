<?php

namespace App\Filament\Resources\ShippingZones\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PincodesRelationManager extends RelationManager
{
    protected static string $relationship = 'pincodes';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('pincode_start')
                    ->required(),
                TextInput::make('pincode_end')
                    ->required(),
                TextInput::make('priority')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('pincode_start')
            ->columns([
                TextColumn::make('pincode_start')
                    ->searchable(),
                TextColumn::make('pincode_end')
                    ->searchable(),
                TextColumn::make('priority')
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                //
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
