<?php

use App\Models\Setting;
use App\Support\ActiveTheme;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('falls back to the default theme when no active theme is configured', function () {
    expect(app(ActiveTheme::class)->name())->toBe('default')
        ->and(app(ActiveTheme::class)->viewPath())->toBe(resource_path('themes/default/views'));
});

test('reads the active theme name from settings', function () {
    Setting::create(['group' => 'theme', 'key' => 'active', 'value' => 'midnight']);

    $theme = app(ActiveTheme::class);

    expect($theme->name())->toBe('midnight')
        ->and($theme->viewPath())->toBe(resource_path('themes/midnight/views'));
});

test('only lists vite entries for files that actually exist', function () {
    // The default theme ships css/app.css + js/app.js; a bogus theme has none.
    Setting::create(['group' => 'theme', 'key' => 'active', 'value' => 'does-not-exist']);

    expect(app(ActiveTheme::class)->viteEntries())->toBe([]);
});

test('lists the default theme among the available themes', function () {
    expect(ActiveTheme::availableThemes())->toContain('default');
});
