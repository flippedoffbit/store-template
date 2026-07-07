<?php

namespace App\Providers;

use App\Support\ActiveTheme;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the `theme::` view namespace against the active theme's view
 * path with the default theme's path as a fallback — Laravel's view finder
 * searches a namespace's paths in array order, so a view missing from a
 * non-default theme silently falls back to the default theme's copy. See
 * THEME_GUIDE.md.
 */
class ThemeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $theme = $this->app->make(ActiveTheme::class);

        $viewPaths = array_unique(array_filter(
            [$theme->viewPath(), $theme->defaultViewPath()],
            fn (string $path) => is_dir($path)
        ));

        View::addNamespace('theme', $viewPaths);

        // Register each theme's `components/` directory as an anonymous
        // component path (active theme first, default as fallback) so views
        // can use plain `<x-button>` etc. and a non-default theme can override
        // a component the same way it overrides a view.
        foreach ($viewPaths as $path) {
            if (is_dir($componentPath = $path.'/components')) {
                Blade::anonymousComponentPath($componentPath);
            }
        }
    }
}
