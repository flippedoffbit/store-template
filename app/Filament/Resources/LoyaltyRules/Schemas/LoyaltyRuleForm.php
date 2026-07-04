<?php

namespace App\Filament\Resources\LoyaltyRules\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LoyaltyRuleForm
{
    /**
     * There is no backed PHP enum for loyalty rule "event" yet (nothing in
     * the codebase consumes LoyaltyRule at runtime yet), so this is a
     * curated list of plausible trigger events rather than an
     * App\Enums\* class. Free text would work too; a Select just keeps
     * values consistent.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('event')
                    ->options([
                        'order_placed' => 'Order placed',
                        'order_delivered' => 'Order delivered',
                        'signup' => 'Signup',
                        'review_submitted' => 'Review submitted',
                        'referral_completed' => 'Referral completed',
                        'birthday' => 'Birthday',
                    ])
                    ->searchable()
                    ->required(),
                TextInput::make('points_per_paise')
                    ->numeric(),
                TextInput::make('fixed_points')
                    ->numeric(),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
                KeyValue::make('conditions')
                    ->columnSpanFull(),
            ]);
    }
}
