<?php

use App\Models\Setting;
use App\Support\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function store(): StoreSettings
{
    return app(StoreSettings::class);
}

test('site name falls back to company name then app name', function () {
    expect(store()->siteName())->toBe(config('app.name'));

    Setting::create(['group' => 'company', 'key' => 'name', 'value' => 'Acme Co']);
    expect(store()->siteName())->toBe('Acme Co');

    Setting::create(['group' => 'branding', 'key' => 'site_name', 'value' => 'Acme Store']);
    expect(store()->siteName())->toBe('Acme Store');
});

test('primary colour normalises and defaults sensibly', function () {
    expect(store()->primaryColor())->toBe('#111827');

    Setting::create(['group' => 'theme', 'key' => 'primary_color', 'value' => '#F00']);
    expect(store()->primaryColor())->toBe('#ff0000');
});

test('primary foreground contrasts the primary colour', function () {
    Setting::create(['group' => 'theme', 'key' => 'primary_color', 'value' => '#111827']);
    expect(store()->primaryForeground())->toBe('#ffffff');

    Setting::updateOrCreate(
        ['group' => 'theme', 'key' => 'primary_color'],
        ['value' => '#fde047'], // light yellow
    );
    expect(app(StoreSettings::class)->primaryForeground())->toBe('#111827');
});

test('primary hover is darker than the primary colour', function () {
    Setting::create(['group' => 'theme', 'key' => 'primary_color', 'value' => '#808080']);

    // Each channel drops by ~0.12*255 ≈ 31 → 0x80 (128) becomes ~0x61 (97).
    expect(app(StoreSettings::class)->primaryHover())->toBe('#616161');
});

test('icon pack only accepts outline or solid', function () {
    expect(store()->iconPack())->toBe('outline');

    Setting::create(['group' => 'theme', 'key' => 'icon_pack', 'value' => 'solid']);
    expect(app(StoreSettings::class)->iconPack())->toBe('solid');

    Setting::updateOrCreate(['group' => 'theme', 'key' => 'icon_pack'], ['value' => 'nonsense']);
    expect(app(StoreSettings::class)->iconPack())->toBe('outline');
});

test('social links drop blank rows and keep valid ones', function () {
    Setting::create(['group' => 'branding', 'key' => 'socials', 'value' => [
        ['platform' => 'instagram', 'url' => 'https://instagram.com/x'],
        ['platform' => '', 'url' => 'https://nope'],
        ['platform' => 'x', 'url' => ''],
    ]]);

    expect(store()->socialLinks())->toBe([
        ['platform' => 'instagram', 'url' => 'https://instagram.com/x'],
    ]);
});

test('asset urls resolve against the public disk and pass through absolute urls', function () {
    Storage::fake('public');

    Setting::create(['group' => 'branding', 'key' => 'logo_path', 'value' => 'branding/logo.png']);
    expect(store()->logoUrl())->toBe(Storage::disk('public')->url('branding/logo.png'));

    Setting::create(['group' => 'branding', 'key' => 'favicon_path', 'value' => 'https://cdn.example.com/fav.ico']);
    expect(app(StoreSettings::class)->faviconUrl())->toBe('https://cdn.example.com/fav.ico');

    expect(app(StoreSettings::class)->logoDarkUrl())->toBeNull();
});

test('icon pack accepts mini', function () {
    Setting::create(['group' => 'theme', 'key' => 'icon_pack', 'value' => 'mini']);
    expect(store()->iconPack())->toBe('mini');
});

test('announcement bar requires both the toggle and non-blank text', function () {
    expect(store()->announcementBar())->toBe(['enabled' => false, 'text' => '', 'url' => null]);

    Setting::create(['group' => 'theme', 'key' => 'announcement', 'value' => [
        'enabled' => true, 'text' => '  ', 'url' => '',
    ]]);
    expect(app(StoreSettings::class)->announcementBar()['enabled'])->toBeFalse();

    Setting::updateOrCreate(['group' => 'theme', 'key' => 'announcement'], ['value' => [
        'enabled' => true, 'text' => 'Free shipping over ₹999', 'url' => '/pages/shipping',
    ]]);
    expect(app(StoreSettings::class)->announcementBar())->toBe([
        'enabled' => true,
        'text' => 'Free shipping over ₹999',
        'url' => '/pages/shipping',
    ]);

    Setting::updateOrCreate(['group' => 'theme', 'key' => 'announcement'], ['value' => [
        'enabled' => false, 'text' => 'Hidden', 'url' => '',
    ]]);
    expect(app(StoreSettings::class)->announcementBar()['enabled'])->toBeFalse();
});

test('footer content settings read with sensible defaults', function () {
    expect(store()->footerDescription())->toBe('')
        ->and(store()->copyrightText())->toBe('')
        ->and(store()->contactEmail())->toBeNull()
        ->and(store()->contactPhone())->toBeNull()
        ->and(store()->footerShowsNewsletter())->toBeTrue()
        ->and(store()->footerShowsContact())->toBeTrue();

    Setting::create(['group' => 'branding', 'key' => 'footer_description', 'value' => 'We ship joy.']);
    Setting::create(['group' => 'branding', 'key' => 'copyright_text', 'value' => '© Acme forever']);
    Setting::create(['group' => 'branding', 'key' => 'contact_email', 'value' => 'hi@acme.test']);
    Setting::create(['group' => 'branding', 'key' => 'contact_phone', 'value' => '+91 98765 43210']);
    Setting::create(['group' => 'theme', 'key' => 'footer_show_newsletter', 'value' => false]);

    $fresh = app(StoreSettings::class);
    expect($fresh->footerDescription())->toBe('We ship joy.')
        ->and($fresh->copyrightText())->toBe('© Acme forever')
        ->and($fresh->contactEmail())->toBe('hi@acme.test')
        ->and($fresh->contactPhone())->toBe('+91 98765 43210')
        ->and($fresh->footerShowsNewsletter())->toBeFalse();
});
