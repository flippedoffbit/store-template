<?php

namespace App\Filament\Resources\GiftCards\Pages;

use App\Filament\Resources\GiftCards\GiftCardResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGiftCard extends CreateRecord
{
    protected static string $resource = GiftCardResource::class;

    /**
     * `balance_paise` is a read-only ledger column with no database
     * default, so it isn't part of the form's dehydrated payload (see
     * GiftCardForm). On create only, it starts out equal to
     * `initial_balance_paise` — every later change must instead go
     * through a GiftCardTransaction.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['balance_paise'] = $data['initial_balance_paise'];

        return $data;
    }
}
