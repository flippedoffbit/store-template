<?php

namespace App\Filament\Resources\PaymentProxies\Pages;

use App\Filament\Resources\PaymentProxies\PaymentProxyResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePaymentProxy extends CreateRecord
{
    protected static string $resource = PaymentProxyResource::class;
}
