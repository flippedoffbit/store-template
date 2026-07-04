<?php

namespace App\Filament\Resources\Media\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MediaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('imageable_type')
                    ->helperText('Fully-qualified model class this media item belongs to, e.g. App\\Models\\Product.')
                    ->required(),
                TextInput::make('imageable_id')
                    ->required()
                    ->numeric(),
                TextInput::make('disk')
                    ->required()
                    ->default('public'),
                TextInput::make('path')
                    ->required(),
                TextInput::make('alt'),
                Toggle::make('is_primary')
                    ->required(),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
