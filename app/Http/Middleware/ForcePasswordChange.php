<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps an admin who still has the shared onboarding password (must_change_password)
 * on the profile page until they set their own. Only redirects full-page GETs, so
 * the Livewire form on the profile page itself still works. The flag is cleared by
 * the User model when the password actually changes.
 */
class ForcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $panel = Filament::getCurrentPanel();

        if (! $user?->must_change_password || ! $panel?->hasProfile()) {
            return $next($request);
        }

        $profileUrl = $panel->getProfileUrl();

        $allowed = $request->method() !== 'GET'
            || rtrim($request->url(), '/') === rtrim($profileUrl, '/')
            || $request->routeIs('filament.*.auth.logout');

        if ($allowed) {
            return $next($request);
        }

        Notification::make()
            ->title('Set a new password to continue')
            ->body('Your account still uses the shared setup password. Please choose your own.')
            ->warning()
            ->persistent()
            ->send();

        return redirect($profileUrl);
    }
}
