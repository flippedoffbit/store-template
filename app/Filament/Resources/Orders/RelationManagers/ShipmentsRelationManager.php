<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Domain\Orders\Services\ShipmentNotificationService;
use App\Models\Shipment;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Shipment carrier/tracking/status fields are legitimately admin-editable
 * fulfillment data (not derived by a domain service), so this relation
 * manager keeps the default create/edit/delete flow — the one bit of
 * domain behavior (firing the shipped+tracking mail) is delegated to
 * ShipmentNotificationService via ->after() hooks below.
 */
class ShipmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'shipments';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('carrier')
                    ->maxLength(255),
                TextInput::make('tracking_number')
                    ->maxLength(255),
                TextInput::make('tracking_url')
                    ->url()
                    ->maxLength(255),
                Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'label_created' => 'Label created',
                        'in_transit' => 'In transit',
                        'out_for_delivery' => 'Out for delivery',
                        'delivered' => 'Delivered',
                        'failed' => 'Failed',
                        'returned' => 'Returned',
                    ])
                    ->default('pending')
                    ->required(),
                DateTimePicker::make('shipped_at'),
                DateTimePicker::make('delivered_at'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('carrier')
            ->columns([
                TextColumn::make('carrier')
                    ->searchable(),
                TextColumn::make('tracking_number')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('shipped_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('delivered_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->after(fn (Shipment $record) => app(ShipmentNotificationService::class)->notifyIfShipped($record)),
            ])
            ->recordActions([
                EditAction::make()
                    ->after(fn (Shipment $record) => app(ShipmentNotificationService::class)->notifyIfShipped($record)),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                //
            ]);
    }
}
