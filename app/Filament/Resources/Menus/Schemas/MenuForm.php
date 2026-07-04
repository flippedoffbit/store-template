<?php

namespace App\Filament\Resources\Menus\Schemas;

use App\Enums\MenuLocation;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                Select::make('location')
                    ->options(MenuLocation::class)
                    ->required(),
            ]);
    }
}
