<?php

namespace App\Filament\Resources\ImportSources\Schemas;

use App\Enums\ImportDriver;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ImportSourceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                Select::make('driver')
                    ->options(ImportDriver::class)
                    ->required(),
                TextInput::make('source_currency')
                    ->default('USD')
                    ->required(),
                KeyValue::make('config')
                    ->helperText('Driver-specific settings, e.g. endpoint URLs or credentials.')
                    ->columnSpanFull(),
                Textarea::make('price_rule')
                    ->label('Price rule (JSON)')
                    ->helperText('JSON object describing how source prices are converted/marked up.')
                    ->rows(6)
                    ->formatStateUsing(fn (mixed $state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT) : $state)
                    ->dehydrateStateUsing(fn (?string $state) => filled($state) ? json_decode($state, true) : null)
                    ->columnSpanFull(),
                Toggle::make('rewrite_descriptions')
                    ->required(),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
            ]);
    }
}
