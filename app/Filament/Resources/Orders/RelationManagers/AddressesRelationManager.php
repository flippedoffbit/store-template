<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Enums\OrderAddressType;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Billing/shipping addresses are immutable snapshots captured at order
 * placement — view only, no create/edit/delete here.
 */
class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->options(OrderAddressType::class)
                    ->disabled(),
                TextInput::make('name')
                    ->disabled(),
                TextInput::make('line1')
                    ->disabled(),
                TextInput::make('line2')
                    ->disabled(),
                TextInput::make('city')
                    ->disabled(),
                TextInput::make('state')
                    ->disabled(),
                TextInput::make('state_code')
                    ->disabled(),
                TextInput::make('pincode')
                    ->disabled(),
                TextInput::make('country')
                    ->disabled(),
                TextInput::make('phone')
                    ->disabled(),
                TextInput::make('gstin')
                    ->disabled(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('type')
                    ->badge(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('line1'),
                TextColumn::make('city'),
                TextColumn::make('state'),
                TextColumn::make('pincode'),
                TextColumn::make('phone'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                //
            ]);
    }
}
