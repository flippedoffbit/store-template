<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\PublishStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                Textarea::make('content')
                    ->label('Content (JSON blocks)')
                    ->columnSpanFull()
                    ->rows(10)
                    ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT) : $state)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? json_decode($state, true) : null),
                Select::make('status')
                    ->options(PublishStatus::class)
                    ->required(),
                TextInput::make('template'),
                TextInput::make('meta_title'),
                TextInput::make('meta_description'),
                DateTimePicker::make('published_at'),
            ]);
    }
}
