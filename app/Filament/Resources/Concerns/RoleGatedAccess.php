<?php

namespace App\Filament\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Default panel-wide permission policy: owner/manager/support can all
 * create and edit (a support agent adding an order note or moderating a
 * review is normal), destructive actions are reserved for owner. Resources
 * that need a stricter rule (payments/refunds — support can view but not
 * override) override these methods themselves rather than changing this
 * shared default.
 */
trait RoleGatedAccess
{
    public static function canCreate(): bool
    {
        return auth()->user()?->hasAnyRole(['owner', 'manager', 'support']) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->hasAnyRole(['owner', 'manager', 'support']) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->hasRole('owner') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->hasRole('owner') ?? false;
    }
}
