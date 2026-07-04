<?php

namespace App\Filament\Resources\PaymentProxies;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\PaymentProxies\Pages\CreatePaymentProxy;
use App\Filament\Resources\PaymentProxies\Pages\EditPaymentProxy;
use App\Filament\Resources\PaymentProxies\Pages\ListPaymentProxies;
use App\Filament\Resources\PaymentProxies\Schemas\PaymentProxyForm;
use App\Filament\Resources\PaymentProxies\Tables\PaymentProxiesTable;
use App\Models\PaymentProxy;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PaymentProxyResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = PaymentProxy::class;

    protected static string|UnitEnum|null $navigationGroup = 'Payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return PaymentProxyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentProxiesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentProxies::route('/'),
            'create' => CreatePaymentProxy::route('/create'),
            'edit' => EditPaymentProxy::route('/{record}/edit'),
        ];
    }
}
