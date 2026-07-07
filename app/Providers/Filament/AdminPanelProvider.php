<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\ForcePasswordChange;
use App\Models\Setting;
use App\Support\StoreSettings;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The admin panel is fully configuration-driven: every capability below reads
 * from config/filament-admin.php (env-overridable). Nothing about branding,
 * navigation, features or security is hard-coded here — see docs/ADMIN_PANEL.md.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class);

        $this->configureBranding($panel);
        $this->configureNavigation($panel);
        $this->configureFeatures($panel);
        $this->configureSecurity($panel);
        $this->configureDashboard($panel);
        $this->configureRenderHooks($panel);

        return $panel
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                ForcePasswordChange::class,
            ]);
    }

    private function configureBranding(Panel $panel): void
    {
        $branding = config('filament-admin.branding');

        // Resolve lazily via a Closure: the company-name fallback hits the
        // `settings` table, which must not be queried while the panel is being
        // built (boot time / console / before migrations run) — only at render.
        $panel->brandName(fn (): string => $branding['brand_name'] ?: app(StoreSettings::class)->siteName());

        // Logo/favicon: an explicit config/env value wins; otherwise fall back
        // to whatever an admin uploaded on the Appearance page. Resolved lazily
        // (render time) so no `settings` query runs during boot/console.
        $panel
            ->brandLogo(fn () => $branding['brand_logo'] ?: app(StoreSettings::class)->logoUrl())
            ->brandLogoHeight($branding['brand_logo_height'])
            ->darkModeBrandLogo(fn () => $branding['dark_mode_brand_logo'] ?: app(StoreSettings::class)->logoDarkUrl())
            ->favicon(fn () => $branding['favicon'] ?: app(StoreSettings::class)->faviconUrl());

        if ($branding['font']) {
            $panel->font($branding['font']);
        }

        if ($width = $this->resolveWidth($branding['max_content_width'])) {
            $panel->maxContentWidth($width);
        }

        $panel->colors(fn (): array => $this->resolveColors());

        // Theme: an explicit `force` locks the panel and hides the toggle;
        // otherwise the toggle is shown/hidden per the dark_mode flag.
        $force = config('filament-admin.theme.force');

        match ($force) {
            'dark' => $panel->darkMode(true, isForced: true),
            'light' => $panel->darkMode(false),
            default => $panel->darkMode((bool) config('filament-admin.theme.dark_mode')),
        };
    }

    private function configureNavigation(Panel $panel): void
    {
        $nav = config('filament-admin.navigation');

        $panel
            ->topNavigation((bool) $nav['top_navigation'])
            ->sidebarCollapsibleOnDesktop((bool) $nav['sidebar_collapsible_desktop'])
            ->sidebarFullyCollapsibleOnDesktop((bool) $nav['sidebar_fully_collapsible']);

        $groups = [];

        foreach ($nav['groups'] ?? [] as $label => $meta) {
            $groups[] = NavigationGroup::make($label)
                ->icon($meta['icon'] ?? null)
                ->collapsible($meta['collapsible'] ?? true);
        }

        if ($groups !== []) {
            $panel->navigationGroups($groups);
        }
    }

    private function configureFeatures(Panel $panel): void
    {
        $features = config('filament-admin.features');

        $panel
            ->spa((bool) $features['spa'])
            ->unsavedChangesAlerts((bool) $features['unsaved_changes_alerts'])
            ->globalSearch((bool) $features['global_search']);

        if ($features['database_notifications']) {
            $panel
                ->databaseNotifications()
                ->databaseNotificationsPolling($features['notifications_polling'] ?: null);
        }

        if ($features['broadcasting']) {
            $panel->broadcasting();
        }
    }

    private function configureSecurity(Panel $panel): void
    {
        $security = config('filament-admin.security');

        if ($security['profile']) {
            $panel->profile(isSimple: (bool) $security['profile_simple']);
        }

        if ($security['password_reset']) {
            $panel->passwordReset();
        }

        if ($security['registration']) {
            $panel->registration();
        }

        if ($security['email_verification']) {
            $panel->emailVerification();
        }

        // 2FA is opt-in and requires the users table + User model changes
        // documented in docs/ADMIN_PANEL.md before it will function.
        if ($security['two_factor']) {
            $panel->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ]);
        }
    }

    private function configureDashboard(Panel $panel): void
    {
        // Register the vendor widgets so the custom Dashboard page can include
        // them; the Dashboard itself decides which widgets to display, in what
        // order, from config. Custom app widgets are auto-discovered.
        $panel
            ->pages([Dashboard::class])
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ]);
    }

    private function configureRenderHooks(Panel $panel): void
    {
        $panel->renderHook(
            PanelsRenderHook::FOOTER,
            fn (): string => view('filament.footer')->render(),
        );
    }

    /**
     * Build the semantic color palette. Each value may be a named Filament
     * palette (a Color constant like 'Amber') or a hex string from which
     * Filament generates a full ramp. Null entries are skipped.
     *
     * @return array<string, array<int|string, string>|string>
     */
    private function resolveColors(): array
    {
        $resolved = [];

        foreach (config('filament-admin.colors') as $name => $value) {
            if (! $value) {
                continue;
            }

            $resolved[$name] = $this->resolveColor($value);
        }

        // Let an admin-chosen brand colour (Appearance page) drive the panel's
        // primary. Only overrides when a value has actually been saved, so the
        // config/env default stands until then. Guarded for fresh databases.
        if ($primary = $this->settingsPrimaryColor()) {
            $resolved['primary'] = $this->resolveColor($primary);
        }

        return $resolved;
    }

    /**
     * The admin-saved brand colour hex, or null when unset / unavailable
     * (fresh DB, missing table, no DB connection during console commands).
     */
    private function settingsPrimaryColor(): ?string
    {
        try {
            if (! Schema::hasTable('settings')) {
                return null;
            }

            $value = Setting::query()->where('group', 'theme')->where('key', 'primary_color')->value('value');

            return is_string($value) && $value !== '' ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<int|string, string>|string
     */
    private function resolveColor(string $value): array|string
    {
        // Hex passes through — Filament derives the shade ramp itself.
        if (str_starts_with($value, '#')) {
            return $value;
        }

        $constant = Color::class.'::'.$value;

        return defined($constant) ? constant($constant) : $value;
    }

    private function resolveWidth(?string $value): ?Width
    {
        if (! $value) {
            return null;
        }

        $constant = Width::class.'::'.$value;

        return defined($constant) ? constant($constant) : null;
    }
}
