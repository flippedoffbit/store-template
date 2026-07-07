<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as BaseLogin;

/**
 * Login page whose failed-attempt throttle is driven by config rather than
 * Filament's hard-coded default of 5. The base page calls `$this->rateLimit(5)`
 * inside authenticate(); overriding the trait method lets us swap the attempt
 * cap for `filament-admin.security.login_throttle` without reimplementing the
 * (MFA-aware) authentication flow.
 *
 * We resolve `$method` here so the rate-limit key stays tied to the real caller
 * (`authenticate`) instead of this override, preserving the base behaviour.
 */
class Login extends BaseLogin
{
    protected function rateLimit($maxAttempts, $decaySeconds = 60, $method = null, $component = null)
    {
        $maxAttempts = (int) config('filament-admin.security.login_throttle', $maxAttempts);
        $method ??= debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, limit: 2)[1]['function'] ?? null;

        return parent::rateLimit($maxAttempts, $decaySeconds, $method, $component);
    }
}
