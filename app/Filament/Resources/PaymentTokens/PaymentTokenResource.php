<?php

namespace App\Filament\Resources\PaymentTokens;

use App\Filament\Resources\Concerns\RoleGatedAccess;
use App\Filament\Resources\PaymentTokens\Pages\ListPaymentTokens;
use App\Filament\Resources\PaymentTokens\Tables\PaymentTokensTable;
use App\Models\PaymentToken;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * PaymentToken is vault data (`gateway_token` is an `encrypted` cast)
 * created exclusively by PaymentTokenVault — this resource is entirely
 * view-only (no form, no create/edit pages). Every field an admin would
 * plausibly want to see (user, gateway, type, brand, last four, expiry,
 * is_default) is already on the table, so a separate view/infolist page
 * wasn't added.
 */
class PaymentTokenResource extends Resource
{
    use RoleGatedAccess;

    protected static ?string $model = PaymentToken::class;

    protected static string|UnitEnum|null $navigationGroup = 'Payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function table(Table $table): Table
    {
        return PaymentTokensTable::configure($table);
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
            'index' => ListPaymentTokens::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }
}
