<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\ActiveTheme;
use App\Support\StoreSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions as FormActions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

/**
 * Branding & appearance controls for the public storefront (and the primary
 * colour, which the admin panel also adopts). Writes to the same group/key
 * `settings` table that `App\Support\StoreSettings` reads — this page is the
 * write side for the `branding` group and the appearance keys under `theme`.
 *
 * Kept separate from the operational `Settings` page so branding stays a
 * focused, visual editing surface (logo/favicon uploads, a colour picker and
 * a social-links repeater) rather than a flat list of key/value inputs.
 */
class Appearance extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paint-brush';

    protected static ?int $navigationSort = 1;

    /**
     * Curated social platforms — each value must have a matching icon in the
     * theme's `partials/social-icons` Blade partial.
     */
    public const SOCIAL_PLATFORMS = [
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'x' => 'X (Twitter)',
        'youtube' => 'YouTube',
        'linkedin' => 'LinkedIn',
        'whatsapp' => 'WhatsApp',
        'pinterest' => 'Pinterest',
        'telegram' => 'Telegram',
        'email' => 'Email',
        'website' => 'Website / other',
    ];

    /**
     * The group/key pairs this page owns, with defaults. Kept in one place so
     * load and save stay in lock-step.
     *
     * @var array<int, array{group: string, key: string, default: mixed}>
     */
    private const KEYS = [
        ['group' => 'branding', 'key' => 'site_name', 'default' => ''],
        ['group' => 'branding', 'key' => 'tagline', 'default' => ''],
        ['group' => 'branding', 'key' => 'logo_path', 'default' => null],
        ['group' => 'branding', 'key' => 'logo_dark_path', 'default' => null],
        ['group' => 'branding', 'key' => 'favicon_path', 'default' => null],
        ['group' => 'branding', 'key' => 'socials', 'default' => []],
        ['group' => 'branding', 'key' => 'footer_description', 'default' => ''],
        ['group' => 'branding', 'key' => 'copyright_text', 'default' => ''],
        ['group' => 'branding', 'key' => 'contact_email', 'default' => ''],
        ['group' => 'branding', 'key' => 'contact_phone', 'default' => ''],
        ['group' => 'theme', 'key' => 'primary_color', 'default' => '#111827'],
        ['group' => 'theme', 'key' => 'icon_pack', 'default' => 'outline'],
        ['group' => 'theme', 'key' => 'active', 'default' => 'default'],
        ['group' => 'theme', 'key' => 'announcement', 'default' => ['enabled' => false, 'text' => '', 'url' => '']],
        ['group' => 'theme', 'key' => 'footer_show_newsletter', 'default' => true],
        ['group' => 'theme', 'key' => 'footer_show_contact', 'default' => true],
    ];

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill($this->loadStateFromDatabase());
    }

    public function form(Schema $schema): Schema
    {
        $themes = ActiveTheme::availableThemes();

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Brand identity')
                    ->description('The name, tagline and imagery shown across the storefront.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('branding.site_name')
                                ->label('Store name')
                                ->placeholder(app(StoreSettings::class)->companyName())
                                ->helperText('Shown in the header, browser tab and footer. Falls back to the company name.')
                                ->maxLength(120),
                            TextInput::make('branding.tagline')
                                ->label('Tagline')
                                ->helperText('A short line shown under the name and in page metadata.')
                                ->maxLength(160),
                        ]),
                        Grid::make(3)->schema([
                            FileUpload::make('branding.logo_path')
                                ->label('Logo')
                                ->image()
                                ->disk('public')
                                ->directory('branding')
                                ->visibility('public')
                                ->imageEditor()
                                ->helperText('Replaces the store name in the header when set.'),
                            FileUpload::make('branding.logo_dark_path')
                                ->label('Logo (dark background)')
                                ->image()
                                ->disk('public')
                                ->directory('branding')
                                ->visibility('public')
                                ->imageEditor()
                                ->helperText('Optional variant used on dark surfaces.'),
                            FileUpload::make('branding.favicon_path')
                                ->label('Favicon')
                                ->image()
                                ->disk('public')
                                ->directory('branding')
                                ->visibility('public')
                                ->helperText('A small square PNG/SVG for the browser tab.'),
                        ]),
                    ]),

                Section::make('Colour & icons')
                    ->description('The primary colour is applied to the storefront and the admin panel.')
                    ->schema([
                        Grid::make(2)->schema([
                            ColorPicker::make('theme.primary_color')
                                ->label('Primary colour')
                                ->helperText('Buttons, links and highlights use this colour.'),
                            Select::make('theme.icon_pack')
                                ->label('Storefront icon style')
                                ->options(['outline' => 'Outline', 'solid' => 'Solid', 'mini' => 'Mini (compact solid)'])
                                ->native(false)
                                ->required(),
                        ]),
                        Select::make('theme.active')
                            ->label('Active theme')
                            ->options(array_combine($themes, $themes))
                            ->native(false)
                            ->required()
                            ->helperText('Storefront theme folder under resources/themes/.'),
                    ]),

                Section::make('Announcement bar')
                    ->description('A slim banner above the header, in the primary colour — for promotions, shipping offers or notices.')
                    ->schema([
                        Toggle::make('theme.announcement.enabled')
                            ->label('Show announcement bar'),
                        Grid::make(2)->schema([
                            TextInput::make('theme.announcement.text')
                                ->label('Text')
                                ->placeholder('Free shipping on orders over ₹999')
                                ->maxLength(200),
                            TextInput::make('theme.announcement.url')
                                ->label('Link (optional)')
                                ->helperText('Makes the whole bar clickable. Full URL or a path like /pages/offers.')
                                ->maxLength(500),
                        ]),
                    ]),

                Section::make('Footer')
                    ->description('The footer builds itself from these fields plus every menu assigned to the "footer" location (each menu becomes a titled column of links — manage them under Content → Menus).')
                    ->schema([
                        Textarea::make('branding.footer_description')
                            ->label('About blurb')
                            ->rows(3)
                            ->helperText('A short paragraph shown under the logo in the footer.')
                            ->maxLength(500),
                        Grid::make(2)->schema([
                            TextInput::make('branding.contact_email')
                                ->label('Contact email')
                                ->email(),
                            TextInput::make('branding.contact_phone')
                                ->label('Contact phone')
                                ->tel(),
                        ]),
                        Grid::make(2)->schema([
                            Toggle::make('theme.footer_show_contact')
                                ->label('Show "Get in touch" column')
                                ->helperText('Contact email/phone and the company address from Settings → Company.')
                                ->inline(false),
                            Toggle::make('theme.footer_show_newsletter')
                                ->label('Show newsletter signup')
                                ->inline(false),
                        ]),
                        TextInput::make('branding.copyright_text')
                            ->label('Copyright line')
                            ->placeholder('© '.now()->year.' '.app(StoreSettings::class)->siteName().'. All rights reserved.')
                            ->helperText('Leave blank to use the automatic line shown in the placeholder.')
                            ->maxLength(200),
                    ]),

                Section::make('Social links')
                    ->description('Rendered as icons in the storefront footer.')
                    ->schema([
                        Repeater::make('branding.socials')
                            ->hiddenLabel()
                            ->addActionLabel('Add social link')
                            ->reorderable()
                            ->defaultItems(0)
                            ->schema([
                                Grid::make(2)->schema([
                                    Select::make('platform')
                                        ->options(self::SOCIAL_PLATFORMS)
                                        ->native(false)
                                        ->required(),
                                    TextInput::make('url')
                                        ->label('URL')
                                        ->required()
                                        ->helperText('Full URL, or a mailto:/tel: link for email/phone.')
                                        ->placeholder('https://instagram.com/yourstore'),
                                ]),
                            ]),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    FormActions::make([
                        Action::make('save')->label('Save appearance')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (self::KEYS as $field) {
            Setting::updateOrCreate(
                ['group' => $field['group'], 'key' => $field['key']],
                ['value' => data_get($state, "{$field['group']}.{$field['key']}", $field['default'])],
            );
        }

        Notification::make()->title('Appearance saved')->success()->send();
    }

    /**
     * @return array<string, mixed>
     */
    private function loadStateFromDatabase(): array
    {
        $data = [];

        foreach (self::KEYS as $field) {
            $value = Setting::query()
                ->where('group', $field['group'])
                ->where('key', $field['key'])
                ->value('value');

            data_set($data, "{$field['group']}.{$field['key']}", $value ?? $field['default']);
        }

        return $data;
    }
}
