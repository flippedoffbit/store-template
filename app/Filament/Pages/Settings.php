<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\ActiveTheme;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions as FormActions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use UnitEnum;

/**
 * A single tabbed page over the `settings` table's group/key/value rows —
 * `App\Support\StoreSettings` is the read-side source of truth for which
 * group/key pairs exist; this page is the write side, kept in sync with it.
 */
class Settings extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    public ?array $data = [];

    /**
     * @var array<string, array<int, array{key: string, type: string, default: mixed, label: string, options?: array<string, string>}>>
     */
    private const FIELDS = [
        'store' => [
            ['key' => 'checkout_reservation_minutes', 'type' => 'integer', 'default' => 30, 'label' => 'Checkout reservation window (minutes)'],
        ],
        'tax' => [
            ['key' => 'home_state_code', 'type' => 'string', 'default' => '27', 'label' => 'Home state code'],
            ['key' => 'prices_include_tax', 'type' => 'boolean', 'default' => false, 'label' => 'Prices include tax'],
            ['key' => 'display_shop', 'type' => 'string', 'default' => 'excl', 'label' => 'Display on shop page', 'options' => ['excl' => 'Exclusive of tax', 'incl' => 'Inclusive of tax']],
            ['key' => 'display_cart', 'type' => 'string', 'default' => 'excl', 'label' => 'Display in cart', 'options' => ['excl' => 'Exclusive of tax', 'incl' => 'Inclusive of tax']],
            ['key' => 'round_at', 'type' => 'string', 'default' => 'line', 'label' => 'Round tax at', 'options' => ['line' => 'Per line', 'subtotal' => 'Subtotal']],
        ],
        'payment' => [
            ['key' => 'ttl_minutes', 'type' => 'integer', 'default' => 20, 'label' => 'Payment TTL (minutes)'],
        ],
        'theme' => [
            ['key' => 'active', 'type' => 'string', 'default' => 'default', 'label' => 'Active theme'],
        ],
    ];

    public function mount(): void
    {
        $this->form->fill($this->loadStateFromDatabase());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Settings')
                    ->tabs(collect(self::FIELDS)->map(
                        fn (array $fields, string $group) => Tab::make(ucfirst($group))->schema(
                            collect($fields)->map(fn (array $field) => $this->makeField($group, $field))->all()
                        )
                    )->values()->all()),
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
                        Action::make('save')->label('Save settings')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (self::FIELDS as $group => $fields) {
            foreach ($fields as $field) {
                Setting::updateOrCreate(
                    ['group' => $group, 'key' => $field['key']],
                    ['value' => data_get($state, "{$group}.{$field['key']}")],
                );
            }
        }

        Notification::make()->title('Settings saved')->success()->send();
    }

    private function makeField(string $group, array $field): TextInput|Toggle|Select
    {
        $name = "{$group}.{$field['key']}";

        if ($group === 'theme' && $field['key'] === 'active') {
            $themes = ActiveTheme::availableThemes();

            return Select::make($name)->label($field['label'])->options(array_combine($themes, $themes))->required();
        }

        if (isset($field['options'])) {
            return Select::make($name)->label($field['label'])->options($field['options'])->required();
        }

        return match ($field['type']) {
            'boolean' => Toggle::make($name)->label($field['label']),
            'integer' => TextInput::make($name)->label($field['label'])->numeric()->required(),
            default => TextInput::make($name)->label($field['label'])->required(),
        };
    }

    private function loadStateFromDatabase(): array
    {
        $data = [];

        foreach (self::FIELDS as $group => $fields) {
            foreach ($fields as $field) {
                $value = Setting::query()->where('group', $group)->where('key', $field['key'])->value('value');
                $data[$group][$field['key']] = $value ?? $field['default'];
            }
        }

        return $data;
    }
}
