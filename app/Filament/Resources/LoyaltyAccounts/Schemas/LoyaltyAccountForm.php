<?php

namespace App\Filament\Resources\LoyaltyAccounts\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LoyaltyAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('points_balance')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Only ever changed by creating a loyalty transaction (ledger entry).'),
                TextInput::make('lifetime_points')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('tier'),
            ]);
    }
}
