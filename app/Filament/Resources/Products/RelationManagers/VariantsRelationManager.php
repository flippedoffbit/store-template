<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\ProductVariant;
use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $recordTitleAttribute = 'sku';

    /**
     * The owning product's variation-defining attributes, memoised for the
     * lifetime of this request (form build + save both call it).
     */
    protected ?Collection $variationAttributesCache = null;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('sku')
                    ->label('SKU')
                    ->required(),
                TextInput::make('name'),
                Section::make('Variant attributes')
                    ->description('Which option this variant represents for each of the product\'s variation attributes.')
                    ->columns(2)
                    ->schema($this->attributeFields())
                    ->visible(fn (): bool => $this->variationAttributes()->isNotEmpty()),
                Select::make('image_id')
                    ->label('Image')
                    ->relationship('image', 'path')
                    ->searchable()
                    ->preload(),
                TextInput::make('price_paise')
                    ->label('Price (₹)')
                    ->money()
                    ->required(),
                TextInput::make('compare_at_price_paise')
                    ->label('Compare-at price (₹)')
                    ->money(),
                TextInput::make('sale_price_paise')
                    ->label('Sale price (₹)')
                    ->money(),
                DateTimePicker::make('sale_starts_at'),
                DateTimePicker::make('sale_ends_at'),
                TextInput::make('cost_paise')
                    ->label('Cost (₹)')
                    ->money(),
                TextInput::make('weight_grams')
                    ->numeric(),
                TextInput::make('barcode'),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
                TextInput::make('position')
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('sku')
            ->modifyQueryUsing(fn ($query) => $query->with('attributeValues'))
            ->columns([
                ImageColumn::make('image.path')
                    ->label('Image'),
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('attributes_summary')
                    ->label('Attributes')
                    ->state(fn (ProductVariant $record): string => $record->attributeValues
                        ->map(fn (AttributeValue $value) => $value->label ?? $value->value)
                        ->implode(' / '))
                    ->toggleable(),
                TextColumn::make('price_paise')
                    ->label('Price')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state),
                TextColumn::make('sale_price_paise')
                    ->label('Sale price')
                    ->formatStateUsing(fn ($state) => $state instanceof Money ? $state->format() : $state)
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('position')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('position')
            ->headerActions([
                CreateAction::make()
                    ->using(function (array $data): ProductVariant {
                        /** @var ProductVariant $variant */
                        $variant = $this->getRelationship()->create($this->withoutAttributeData($data));
                        $this->syncVariantAttributes($variant, $data);

                        return $variant;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(function (array $data, ProductVariant $record): array {
                        $record->loadMissing('attributeValues');

                        foreach ($record->attributeValues as $value) {
                            $data['attr_'.$value->pivot->attribute_id] = $value->id;
                        }

                        return $data;
                    })
                    ->using(function (ProductVariant $record, array $data): ProductVariant {
                        $record->update($this->withoutAttributeData($data));
                        $this->syncVariantAttributes($record, $data);

                        return $record;
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * One Select per variation attribute of the owning product. Field names are
     * `attr_{attributeId}`; they are not model columns, so they're stripped
     * before the variant is written and applied to the pivot afterwards.
     *
     * @return array<int, Select>
     */
    protected function attributeFields(): array
    {
        return $this->variationAttributes()
            ->map(fn (Attribute $attribute): Select => Select::make('attr_'.$attribute->id)
                ->label($attribute->name)
                ->options($this->attributeValueOptions($attribute))
                ->native(false)
                ->required())
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function attributeValueOptions(Attribute $attribute): array
    {
        $raw = $attribute->pivot->options ?? null;
        $optionIds = is_array($raw)
            ? collect($raw)
            : collect(json_decode($raw ?? '[]', true) ?: []);

        return $attribute->values()
            ->when($optionIds->isNotEmpty(), fn ($query) => $query->whereIn('id', $optionIds->all()))
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(fn (AttributeValue $value): array => [$value->id => $value->label ?? $value->value])
            ->all();
    }

    /**
     * The owning product's variation-defining attributes, in pivot position order.
     */
    protected function variationAttributes(): Collection
    {
        return $this->variationAttributesCache ??= $this->getOwnerRecord()
            ->attributes()
            ->wherePivot('is_variation', true)
            ->orderBy('product_attribute.position')
            ->get();
    }

    /**
     * Write the variant's attribute combination to the product_attribute_value
     * pivot: one (attribute_id, attribute_value_id) row per variation attribute.
     *
     * @param  array<string, mixed>  $data
     */
    protected function syncVariantAttributes(ProductVariant $variant, array $data): void
    {
        $sync = [];

        foreach ($this->variationAttributes() as $attribute) {
            $valueId = $data['attr_'.$attribute->id] ?? null;

            if ($valueId) {
                $sync[(int) $valueId] = ['attribute_id' => $attribute->id];
            }
        }

        $variant->attributeValues()->sync($sync);
    }

    /**
     * Drop the non-column `attr_*` selections so the variant model save is clean.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function withoutAttributeData(array $data): array
    {
        return collect($data)
            ->reject(fn ($value, string $key): bool => str_starts_with($key, 'attr_'))
            ->all();
    }
}
