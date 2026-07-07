<?php

namespace App\Filament\Resources\SubscriptionPlans\Schemas;

use App\Enums\BillingInterval;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SubscriptionPlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->relationship('product', 'name')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Select::make('billing_interval')
                    ->options(BillingInterval::class)
                    ->required(),
                TextInput::make('interval_count')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('price_paise')
                    ->label('Price (₹)')
                    ->required()
                    ->money(),
                TextInput::make('signup_fee_paise')
                    ->label('Signup fee (₹)')
                    ->required()
                    ->money()
                    ->default(0),
                TextInput::make('trial_days')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('max_cycles')
                    ->numeric(),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
