<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Reads the active theme name from `settings` (group `theme`, key `active`),
 * defaulting to `default`. See THEME_GUIDE.md for the full resolution
 * contract this backs (ThemeServiceProvider uses this for view-path fallback).
 */
class ActiveTheme
{
    /**
     * Guards against a genuinely fresh database (e.g. the very first
     * `artisan migrate` on a new clone) — this is read from
     * ThemeServiceProvider::boot(), which runs before every artisan command
     * including the migration that would create the `settings` table.
     */
    public function name(): string
    {
        if (! Schema::hasTable('settings')) {
            return 'default';
        }

        $setting = Setting::query()->where('group', 'theme')->where('key', 'active')->first();

        return (string) ($setting?->value ?? 'default');
    }

    public function viewPath(): string
    {
        return resource_path("themes/{$this->name()}/views");
    }

    public function defaultViewPath(): string
    {
        return resource_path('themes/default/views');
    }

    /**
     * @return array<int, string>
     */
    public function viteEntries(): array
    {
        $name = $this->name();

        return array_values(array_filter([
            "resources/themes/{$name}/css/app.css",
            "resources/themes/{$name}/js/app.js",
        ], fn (string $entry) => File::exists(base_path($entry))));
    }

    /**
     * @return array<int, string>
     */
    public static function availableThemes(): array
    {
        $themesDir = resource_path('themes');

        if (! File::isDirectory($themesDir)) {
            return ['default'];
        }

        return collect(File::directories($themesDir))
            ->map(fn (string $path) => basename($path))
            ->values()
            ->all();
    }
}
