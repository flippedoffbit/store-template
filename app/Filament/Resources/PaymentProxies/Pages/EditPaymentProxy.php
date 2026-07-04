<?php

namespace App\Filament\Resources\PaymentProxies\Pages;

use App\Filament\Resources\PaymentProxies\PaymentProxyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaymentProxy extends EditRecord
{
    protected static string $resource = PaymentProxyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
