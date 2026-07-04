<?php

namespace App\Filament\Resources\ApiCredentials\Pages;

use App\Filament\Resources\ApiCredentials\ApiCredentialResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateApiCredential extends CreateRecord
{
    protected static string $resource = ApiCredentialResource::class;

    private string $plaintextSecret;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['key_id'] = filled($data['key_id'] ?? null) ? $data['key_id'] : Str::random(24);
        $this->plaintextSecret = filled($data['secret'] ?? null) ? $data['secret'] : Str::random(40);
        unset($data['secret']);
        $data['secret_hash'] = Hash::make($this->plaintextSecret);

        return $data;
    }

    protected function afterCreate(): void
    {
        Notification::make()
            ->title('API credential created')
            ->body("Key ID: {$this->record->key_id}\nSecret: {$this->plaintextSecret}\n\nThis secret cannot be shown again — copy it now.")
            ->persistent()
            ->success()
            ->send();
    }
}
