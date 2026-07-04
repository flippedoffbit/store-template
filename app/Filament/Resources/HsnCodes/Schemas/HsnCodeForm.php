<?php

namespace App\Filament\Resources\HsnCodes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class HsnCodeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                TextInput::make('description')
                    ->required(),
                TextInput::make('gst_rate_bps')
                    ->required()
                    ->numeric()
                    ->helperText('1800 = 18%'),
            ]);
    }
}
