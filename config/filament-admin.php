<?php

// Central, env-overridable configuration for the Filament admin panel.
// `App\Providers\Filament\AdminPanelProvider` reads every key here — nothing
// about the panel's branding, navigation, features or security is hard-coded.
// See docs/ADMIN_PANEL.md for a description of each key.
//
// Colors accept either a named Filament palette (e.g. 'Amber', 'Blue', 'Rose'
// — any constant on Filament\Support\Colors\Color) or a hex string like
// '#f59e0b', from which Filament generates a full shade ramp.

return [

    /*
    |--------------------------------------------------------------------------
    | Branding
    |--------------------------------------------------------------------------
    | Identity shown in the sidebar/topbar and browser tab. `brand_name` falls
    | back to the store's configured company name (App\Support\StoreSettings)
    | when left null, so the panel matches the storefront out of the box.
    */
    'branding' => [
        'brand_name' => env('FILAMENT_BRAND_NAME'), // null => StoreSettings::companyName()
        'brand_logo' => env('FILAMENT_BRAND_LOGO'), // asset path or URL, e.g. 'images/logo.svg'
        'dark_mode_brand_logo' => env('FILAMENT_BRAND_LOGO_DARK'),
        'brand_logo_height' => env('FILAMENT_BRAND_LOGO_HEIGHT', '1.5rem'),
        'favicon' => env('FILAMENT_FAVICON'), // asset path, e.g. 'images/favicon.png'
        'font' => env('FILAMENT_FONT', 'Inter'), // Google Font family name
        // Panel content width: 'ScreenSmall' | 'ScreenMedium' | 'ScreenLarge' |
        // 'ScreenExtraLarge' | 'ScreenTwoExtraLarge' | 'Full'. Null uses Filament's default.
        'max_content_width' => env('FILAMENT_MAX_CONTENT_WIDTH'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Colors
    |--------------------------------------------------------------------------
    | Semantic palette. Only `primary` is required; the rest fall back to
    | Filament's defaults when left null.
    */
    'colors' => [
        'primary' => env('FILAMENT_COLOR_PRIMARY', 'Amber'),
        'danger' => env('FILAMENT_COLOR_DANGER'),
        'warning' => env('FILAMENT_COLOR_WARNING'),
        'success' => env('FILAMENT_COLOR_SUCCESS'),
        'info' => env('FILAMENT_COLOR_INFO'),
        'gray' => env('FILAMENT_COLOR_GRAY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Theme
    |--------------------------------------------------------------------------
    | `dark_mode` shows the light/dark toggle. `force` locks the panel to one
    | theme and hides the toggle: 'light', 'dark', or null to let users choose.
    */
    'theme' => [
        'dark_mode' => env('FILAMENT_DARK_MODE', true),
        'force' => env('FILAMENT_FORCE_THEME'), // 'light' | 'dark' | null
    ],

    /*
    |--------------------------------------------------------------------------
    | Navigation
    |--------------------------------------------------------------------------
    | `groups` is the ordered, decorated definition of every sidebar group.
    | Order here is the order shown. Resources already reference these labels
    | via their $navigationGroup, so they slot in automatically. A resource
    | whose group label is missing here still renders (ungrouped/appended).
    */
    'navigation' => [
        'top_navigation' => env('FILAMENT_TOP_NAVIGATION', false),
        'sidebar_collapsible_desktop' => env('FILAMENT_SIDEBAR_COLLAPSIBLE', true),
        'sidebar_fully_collapsible' => env('FILAMENT_SIDEBAR_FULLY_COLLAPSIBLE', false),

        'groups' => [
            'Catalog' => ['icon' => 'heroicon-o-rectangle-stack', 'collapsible' => true],
            'Orders' => ['icon' => 'heroicon-o-shopping-bag', 'collapsible' => true],
            'Payments' => ['icon' => 'heroicon-o-credit-card', 'collapsible' => true],
            'Marketing & Coupons' => ['icon' => 'heroicon-o-megaphone', 'collapsible' => true],
            'Tax & Shipping' => ['icon' => 'heroicon-o-truck', 'collapsible' => true],
            'Wallet & Loyalty' => ['icon' => 'heroicon-o-gift', 'collapsible' => true],
            'Subscriptions' => ['icon' => 'heroicon-o-arrow-path', 'collapsible' => true],
            'Content' => ['icon' => 'heroicon-o-document-text', 'collapsible' => true],
            'Import' => ['icon' => 'heroicon-o-arrow-down-tray', 'collapsible' => true],
            'Settings' => ['icon' => 'heroicon-o-cog-6-tooth', 'collapsible' => true],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    | Panel-wide capabilities. `broadcasting` requires a running broadcast
    | driver (Reverb/Pusher) — leave off unless one is configured.
    */
    'features' => [
        'spa' => env('FILAMENT_SPA', true),
        'unsaved_changes_alerts' => env('FILAMENT_UNSAVED_CHANGES_ALERTS', true),
        'global_search' => env('FILAMENT_GLOBAL_SEARCH', true),
        'database_notifications' => env('FILAMENT_DATABASE_NOTIFICATIONS', true),
        'notifications_polling' => env('FILAMENT_NOTIFICATIONS_POLLING', '30s'),
        'broadcasting' => env('FILAMENT_BROADCASTING', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    | `login_throttle` caps failed logins per minute. `two_factor` and
    | `email_verification` are wired here but require follow-up model/migration
    | changes to activate — see docs/ADMIN_PANEL.md before enabling.
    */
    'security' => [
        'profile' => env('FILAMENT_PROFILE', true),
        'profile_simple' => env('FILAMENT_PROFILE_SIMPLE', true),
        'login_throttle' => (int) env('FILAMENT_LOGIN_THROTTLE', 5),
        'password_reset' => env('FILAMENT_PASSWORD_RESET', false),
        'registration' => env('FILAMENT_REGISTRATION', false),
        'email_verification' => env('FILAMENT_EMAIL_VERIFICATION', false),
        'two_factor' => env('FILAMENT_TWO_FACTOR', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    | Column count and the ordered set of widgets shown on the dashboard. Set a
    | widget to false to hide it. `App\Filament\Pages\Dashboard` reads this.
    */
    'dashboard' => [
        'columns' => (int) env('FILAMENT_DASHBOARD_COLUMNS', 2),
        'filters' => env('FILAMENT_DASHBOARD_FILTERS', true), // date-range filter bar
        'widgets' => [
            'account' => true,
            'revenue_overview' => true,
            'orders_by_status' => true,
            'low_stock' => true,
            'stuck_payments' => true,
            'gateway_success_rate' => true,
            'filament_info' => false,
        ],
    ],

];
