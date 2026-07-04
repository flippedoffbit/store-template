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
                    ->disabled(fn (string $operation) => $operation === 'edit')
                    ->helperText(fn (string $operation) => $operation === 'create'
                        ? 'Leave blank to auto-generate. Fixed once the credential is created.'
                        : 'Public identifier — fixed once the credential is created.'),
                // Plaintext, never persisted directly: CreateApiCredential's
                // mutateFormDataBeforeCreate() reads this, hashes it into
                // secret_hash, and strips it from the data before the model
                // is created — it can never be retrieved again after
                // afterCreate() shows it once (revoke and issue a new
                // credential instead).
                TextInput::make('secret')
                    ->password()
                    ->revealable()
                    ->visible(fn (string $operation) => $operation === 'create')
                    ->helperText('Leave blank to auto-generate a secure secret. Shown once after saving — copy it immediately.'),
                TagsInput::make('permissions')
                    ->placeholder('Add a permission, e.g. orders.read'),
                DateTimePicker::make('last_used_at')
                    ->disabled()
                    ->dehydrated(false),
                DateTimePicker::make('revoked_at'),
            ]);
    }
}
