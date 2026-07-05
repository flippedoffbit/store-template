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
     * The events actually consumed at runtime by
     * App\Domain\Wallet\Services\LoyaltyEarningService are `signup`,
     * `order_paid` and `review_submitted`; the rest are reserved for future
     * hooks. `points_per_paise` is read as the paise required to earn one
     * point (e.g. 10000 → 1 point per ₹100 spent); `fixed_points` is a flat
     * award for the event. Set either or both.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('event')
                    ->options([
                        'order_paid' => 'Order paid',
                        'signup' => 'Signup',
                        'review_submitted' => 'Review submitted',
                        'order_placed' => 'Order placed (reserved)',
                        'order_delivered' => 'Order delivered (reserved)',
                        'referral_completed' => 'Referral completed (reserved)',
                        'birthday' => 'Birthday (reserved)',
                    ])
                    ->searchable()
                    ->required(),
                TextInput::make('points_per_paise')
                    ->label('Paise per point (e.g. 10000 = 1 point per ₹100)')
                    ->numeric(),
                TextInput::make('fixed_points')
                    ->label('Flat points for this event')
                    ->numeric(),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
                KeyValue::make('conditions')
                    ->columnSpanFull(),
            ]);
    }
}
