<?php

namespace App\Filament\Resources\PaymentTokens\Pages;

use App\Filament\Resources\PaymentTokens\PaymentTokenResource;
use Filament\Resources\Pages\ListRecords;

class ListPaymentTokens extends ListRecords
{
    protected static string $resource = PaymentTokenResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
