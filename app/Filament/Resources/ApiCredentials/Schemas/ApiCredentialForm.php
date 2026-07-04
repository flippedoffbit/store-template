<?php

namespace App\Filament\Resources\ApiCredentials\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ApiCredentialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->required(),
                TextInput::make('label')
                    ->required(),
                TextInput::make('key_id')
                    ->label('Key ID')
                    ->required(fn (string $operation) => $operation === 'create')
                    ->disabled(fn (string $operation) => $operation === 'edit')
                    ->helperText('Public identifier — fixed once the credential is created.'),
                // The hash is write-only: it is never re-displayed, and cannot
                // be changed after creation (revoke and issue a new credential
                // instead).
                TextInput::make('secret_hash')
                    ->label('Secret hash')
                    ->password()
                    ->required()
                    ->visible(fn (string $operation) => $operation === 'create'),
                TagsInput::make('permissions')
                    ->placeholder('Add a permission, e.g. orders.read'),
                DateTimePicker::make('last_used_at')
                    ->disabled()
                    ->dehydrated(false),
                DateTimePicker::make('revoked_at'),
            ]);
    }
}
