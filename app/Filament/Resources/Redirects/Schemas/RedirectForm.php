<?php

namespace App\Filament\Resources\Redirects\Schemas;

use App\Models\Redirect;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('from_path')
                    ->required(),
                TextInput::make('to_path')
                    ->required(),
                Select::make('status_code')
                    ->label('Status code')
                    ->options([
                        301 => '301 (Permanent)',
                        302 => '302 (Temporary)',
                    ])
                    ->default(301)
                    ->required(),
                Placeholder::make('hits')
                    ->content(fn (?Redirect $record) => $record?->hits ?? 0),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
            ]);
    }
}
