<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Domain\Orders\Services\OrderFeeService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Fees are normally added via OrderFeeService::addFee(), which also keeps
 * the order's fee_total_paise/grand_total_paise in sync. A raw Eloquent
 * create form here would desync those totals, so "Add fee" is a custom
 * header action that calls the service instead of Filament's default
 * CreateAction. There's no edit/delete — the service doesn't support
 * mutating or removing a fee once added, so exposing that here would be
 * misleading.
 */
class FeesRelationManager extends RelationManager
{
    protected static string $relationship = 'fees';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->disabled(),
                TextInput::make('amount_paise')
                    ->label('Amount (₹)')
                    ->disabled()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextInput::make('tax_paise')
                    ->label('Tax (₹)')
                    ->disabled()
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                Toggle::make('taxable')
                    ->disabled(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('amount_paise')
                    ->label('Amount (₹)')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('tax_paise')
                    ->label('Tax (₹)')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                IconColumn::make('taxable')
                    ->boolean(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Action::make('addFee')
                    ->label('Add fee')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('amount')
                            ->label('Amount (₹)')
                            ->numeric()
                            ->required(),
                        TextInput::make('tax')
                            ->label('Tax (₹)')
                            ->numeric()
                            ->default(0),
                        Toggle::make('taxable')
                            ->default(false),
                    ])
                    ->action(function (array $data): void {
                        app(OrderFeeService::class)->addFee(
                            $this->getOwnerRecord(),
                            $data['name'],
                            Money::ofRupees((string) $data['amount']),
                            Money::ofRupees((string) ($data['tax'] ?? 0)),
                            (bool) ($data['taxable'] ?? false),
                        );
                    })
                    ->visible(fn (): bool => (bool) $this->getOwnerRecord()->is_editable),
            ])
            ->recordActions([
                //
            ])
            ->toolbarActions([
                //
            ]);
    }
}
