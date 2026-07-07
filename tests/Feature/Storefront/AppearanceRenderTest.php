<?php

use App\Models\Menu;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The storefront layout is driven by admin-editable branding settings — this
 * asserts the home page reflects them in the rendered HTML.
 */
test('the storefront layout injects the admin brand colour, favicon and name', function () {
    Setting::create(['group' => 'branding', 'key' => 'site_name', 'value' => 'Test Emporium']);
    Setting::create(['group' => 'branding', 'key' => 'favicon_path', 'value' => 'https://cdn.example.com/fav.png']);
    Setting::create(['group' => 'theme', 'key' => 'primary_color', 'value' => '#0ea5e9']);

    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee('--color-primary: #0ea5e9', escape: false);
    $response->assertSee('<link rel="icon" href="https://cdn.example.com/fav.png">', escape: false);
    $response->assertSee('Test Emporium', escape: false);
});

test('the brand colour override is emitted inside a style block', function () {
    Setting::create(['group' => 'theme', 'key' => 'primary_color', 'value' => '#123456']);

    $html = $this->get('/')->assertOk()->getContent();

    $stylePos = strpos($html, '--color-primary: #123456');
    $headEnd = stripos($html, '</head>');

    expect($stylePos)->not->toBeFalse()
        ->and($stylePos)->toBeLessThan($headEnd); // injected in <head>
});

test('the announcement bar renders only when enabled, as a link when a url is set', function () {
    $this->get('/')->assertOk()->assertDontSee('Monsoon sale');

    Setting::create(['group' => 'theme', 'key' => 'announcement', 'value' => [
        'enabled' => true, 'text' => 'Monsoon sale — 20% off', 'url' => '/pages/sale',
    ]]);

    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('Monsoon sale — 20% off')
        ->and($html)->toContain('href="/pages/sale"');
});

test('footer menus render as titled columns with resolved links', function () {
    $support = Menu::create(['name' => 'Support', 'location' => 'footer']);
    $support->items()->create(['label' => 'Shipping policy', 'link_type' => 'url', 'link_target' => '/pages/shipping', 'sort_order' => 1]);

    $company = Menu::create(['name' => 'Company', 'location' => 'footer']);
    $company->items()->create(['label' => 'About us', 'link_type' => 'url', 'link_target' => '/pages/about', 'sort_order' => 1]);

    $response = $this->get('/')->assertOk();
    $response->assertSee('Support');
    $response->assertSee('Company');
    $response->assertSee('Shipping policy');
    $response->assertSee('About us');
});

test('the footer shows contact details and honours the copyright override', function () {
    Setting::create(['group' => 'branding', 'key' => 'contact_email', 'value' => 'care@store.test']);
    Setting::create(['group' => 'branding', 'key' => 'contact_phone', 'value' => '+91 90000 00000']);
    Setting::create(['group' => 'branding', 'key' => 'copyright_text', 'value' => 'Handmade in Pune with care.']);

    $response = $this->get('/')->assertOk();
    $response->assertSee('Get in touch');
    $response->assertSee('care@store.test');
    $response->assertSee('Handmade in Pune with care.');
});

test('the footer newsletter form can be toggled off', function () {
    $this->get('/')->assertOk()->assertSeeLivewire(\App\Livewire\Storefront\NewsletterSignup::class);

    Setting::create(['group' => 'theme', 'key' => 'footer_show_newsletter', 'value' => false]);

    $this->get('/')->assertOk()->assertDontSeeLivewire(\App\Livewire\Storefront\NewsletterSignup::class);
});

test('the footer newsletter form subscribes an email', function () {
    Livewire\Livewire::test(\App\Livewire\Storefront\NewsletterSignup::class)
        ->set('email', 'reader@example.com')
        ->call('subscribe')
        ->assertSet('subscribed', true);

    expect(\App\Models\NewsletterSubscriber::where('email', 'reader@example.com')->exists())->toBeTrue();
});
