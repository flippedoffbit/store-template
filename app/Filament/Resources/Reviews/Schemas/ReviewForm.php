<?php

namespace App\Filament\Resources\Reviews\Schemas;

use App\Enums\ReviewStatus;
use App\Models\Review;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabled(fn (string $operation) => $operation === 'edit')
                    ->dehydrated(),
                Select::make('user_id')
                    ->label('Author')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->disabled(fn (string $operation) => $operation === 'edit')
                    ->dehydrated(),
                Select::make('order_item_id')
                    ->label('Order item')
                    ->relationship('orderItem', 'id')
                    ->searchable()
                    ->preload()
                    ->disabled(fn (string $operation) => $operation === 'edit')
                    ->dehydrated(),
                TextInput::make('rating')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(5),
                TextInput::make('title'),
                Textarea::make('body')
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(ReviewStatus::class)
                    ->required(),
                Toggle::make('is_verified_purchase')
                    ->label('Verified purchase')
                    ->disabled()
                    ->dehydrated(),
                Placeholder::make('helpful_count')
                    ->label('Helpful count')
                    ->content(fn (?Review $record) => $record?->helpful_count ?? 0),
                Placeholder::make('moderated_by')
                    ->label('Moderated by')
                    ->content(fn (?Review $record) => $record?->moderatedBy?->name ?? '—'),
                Placeholder::make('moderated_at')
                    ->label('Moderated at')
                    ->content(fn (?Review $record) => $record?->moderated_at?->toDayDateTimeString() ?? '—'),
            ]);
    }
}
