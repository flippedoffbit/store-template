<?php

use App\Filament\Pages\Appearance;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\RelationManagers\ItemsRelationManager;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function appearanceOwner(): User
{
    $user = User::factory()->create();
    Role::findOrCreate('owner', 'web');
    $user->assignRole('owner');

    return $user;
}

test('the appearance page saves branding and theme settings', function () {
    $this->actingAs(appearanceOwner());

    Livewire::test(Appearance::class)
        ->fillForm([
            'branding' => [
                'site_name' => 'Nimbus Store',
                'tagline' => 'Everything, delivered',
                'socials' => [
                    ['platform' => 'instagram', 'url' => 'https://instagram.com/nimbus'],
                ],
            ],
            'theme' => [
                'primary_color' => '#7c3aed',
                'icon_pack' => 'solid',
                'active' => 'default',
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::where('group', 'branding')->where('key', 'site_name')->value('value'))->toBe('Nimbus Store')
        ->and(Setting::where('group', 'theme')->where('key', 'primary_color')->value('value'))->toBe('#7c3aed')
        ->and(Setting::where('group', 'theme')->where('key', 'icon_pack')->value('value'))->toBe('solid')
        ->and(Setting::where('group', 'branding')->where('key', 'socials')->value('value'))->toBe([
            ['platform' => 'instagram', 'url' => 'https://instagram.com/nimbus'],
        ]);
});

test('a footer menu item links to a CMS page with an icon', function () {
    $this->actingAs(appearanceOwner());

    $menu = Menu::create(['name' => 'Footer', 'location' => 'footer']);
    $page = Page::factory()->create(['slug' => 'shipping-policy', 'title' => 'Shipping Policy']);

    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $menu,
        'pageClass' => EditMenu::class,
    ])
        ->callTableAction('create', data: [
            'label' => 'Shipping',
            'icon' => 'heroicon-o-truck',
            'link_type' => 'page',
            'link_target' => $page->slug,
            'sort_order' => 0,
        ])
        ->assertHasNoTableActionErrors();

    $item = MenuItem::first();

    expect($item)->not->toBeNull()
        ->and($item->icon)->toBe('heroicon-o-truck')
        ->and($item->link_target)->toBe('shipping-policy')
        ->and($item->resolvedUrl())->toBe(route('pages.show', ['page' => 'shipping-policy']));
});

test('the appearance page saves announcement bar and footer settings', function () {
    $this->actingAs(appearanceOwner());

    Livewire::test(Appearance::class)
        ->fillForm([
            'branding' => [
                'footer_description' => 'Small-batch goods, shipped nationwide.',
                'copyright_text' => '© Nimbus, est. 2020',
                'contact_email' => 'care@nimbus.test',
                'contact_phone' => '+91 90000 00000',
            ],
            'theme' => [
                'announcement' => ['enabled' => true, 'text' => 'Diwali sale is live', 'url' => '/pages/sale'],
                'footer_show_newsletter' => false,
                'footer_show_contact' => true,
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::where('group', 'theme')->where('key', 'announcement')->value('value'))->toBe([
        'enabled' => true, 'text' => 'Diwali sale is live', 'url' => '/pages/sale',
    ])
        ->and(Setting::where('group', 'branding')->where('key', 'footer_description')->value('value'))->toBe('Small-batch goods, shipped nationwide.')
        ->and(Setting::where('group', 'branding')->where('key', 'copyright_text')->value('value'))->toBe('© Nimbus, est. 2020')
        ->and(Setting::where('group', 'theme')->where('key', 'footer_show_newsletter')->value('value'))->toBe(false);
});
