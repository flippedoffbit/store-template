<?php

namespace App\Filament\Resources\Coupons\RelationManagers;

use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Redemption records are created elsewhere in the domain when an order
 * actually uses the coupon — this is a view-only audit trail, no admin
 * create/edit/delete.
 */
class RedemptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'redemptions';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('user.name')
                    ->label('User')
                    ->disabled(),
                TextInput::make('order.number')
                    ->label('Order')
                    ->disabled(),
                TextInput::make('discount_paise')
                    ->label('Discount (₹)')
                    ->disabled()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextInput::make('redeemed_at')
                    ->disabled(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable(),
                TextColumn::make('order.number')
                    ->label('Order')
                    ->searchable(),
                TextColumn::make('discount_paise')
                    ->label('Discount')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('redeemed_at')
                    ->dateTime()
                    ->sortable(),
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
