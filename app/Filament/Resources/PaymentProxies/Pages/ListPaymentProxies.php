<?php

namespace App\Filament\Resources\PaymentProxies\Pages;

use App\Filament\Resources\PaymentProxies\PaymentProxyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPaymentProxies extends ListRecords
{
    protected static string $resource = PaymentProxyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
