<?php

namespace App\Livewire\Storefront;

use App\Enums\StockNotificationStatus;
use App\Livewire\Concerns\HasCart;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockNotification;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Renders the swatch/pill picker for a product's variant-defining
 * attributes and resolves the exact ProductVariant for the current
 * selection. All the expensive lookups (which attribute values this
 * product actually offers, and which combinations resolve to a real,
 * in-stock variant) are precomputed once in mount() into plain-array
 * state so re-renders (on every wire:click) are pure array lookups —
 * no queries.
 */
class ProductVariantPicker extends Component
{
    use HasCart;

    public Product $product;

    /**
     * One entry per variant-defining attribute, in `product_attribute.position`
     * order: ['attribute_id' => int, 'attribute_name' => string, 'attribute_type' => string, 'values' => array].
     *
     * @var array<int, array<string, mixed>>
     */
    public array $definingAttributes = [];

    /**
     * Every existing active variant's exact attribute combination, keyed by
     * a stable "attributeId:valueId|attributeId:valueId" signature (sorted
     * by attribute id) so lookups don't depend on selection order.
     *
     * @var array<string, array{variant_id: int, available: int, price: string}>
     */
    public array $variantIndex = [];

    /**
     * attribute_id => currently selected attribute_value_id.
     *
     * @var array<int, int>
     */
    public array $selected = [];

    public int $quantity = 1;

    public string $notifyEmail = '';

    public bool $notifySubmitted = false;

    public function mount(Product $product): void
    {
        $this->product = $product;
        $this->notifyEmail = auth()->user()?->email ?? '';

        $variants = $product->variants()
            ->where('is_active', true)
            ->with(['attributeValues', 'inventoryItem'])
            ->orderBy('position')
            ->get();

        $this->definingAttributes = $this->buildDefiningAttributes($product, $variants);
        $this->variantIndex = $this->buildVariantIndex($variants);

        $default = $variants->firstWhere('id', $product->default_variant_id) ?? $variants->first();

        if ($default) {
            foreach ($default->attributeValues as $value) {
                $this->selected[(int) $value->pivot->attribute_id] = $value->id;
            }
        }
    }

    /**
     * @param  Collection<int, ProductVariant>  $variants
     * @return array<int, array<string, mixed>>
     */
    private function buildDefiningAttributes(Product $product, $variants): array
    {
        $pivotRows = $product->attributes()
            ->wherePivot('is_variation', true)
            ->orderBy('product_attribute.position')
            ->get();

        $valuesById = AttributeValue::query()
            ->whereIn('id', $variants->flatMap(fn (ProductVariant $variant) => $variant->attributeValues->pluck('id')))
            ->get()
            ->keyBy('id');

        $result = [];

        foreach ($pivotRows as $attribute) {
            $rawOptions = $attribute->pivot->options;
            $optionIds = is_array($rawOptions)
                ? collect($rawOptions)
                : collect(json_decode($rawOptions ?? '[]', true) ?: []);

            // The demo/seed data doesn't always populate the pivot's
            // `options` subset — fall back to whatever values this
            // attribute's variants actually use.
            if ($optionIds->isEmpty()) {
                $optionIds = $variants
                    ->flatMap(fn (ProductVariant $variant) => $variant->attributeValues)
                    ->filter(fn (AttributeValue $value) => (int) $value->pivot->attribute_id === (int) $attribute->id)
                    ->pluck('id')
                    ->unique();
            }

            $values = $optionIds
                ->map(fn ($id) => $valuesById->get($id))
                ->filter()
                ->sortBy('sort_order')
                ->values()
                ->map(fn (AttributeValue $value) => [
                    'id' => $value->id,
                    'value' => $value->value,
                    'label' => $value->label ?? $value->value,
                    'color_hex' => $value->color_hex,
                    'image_path' => $value->image_path,
                ])
                ->all();

            if ($values === []) {
                continue;
            }

            $result[] = [
                'attribute_id' => $attribute->id,
                'attribute_name' => $attribute->name,
                'attribute_type' => $attribute->type->value,
                'values' => $values,
            ];
        }

        return $result;
    }

    /**
     * @param  Collection<int, ProductVariant>  $variants
     * @return array<string, array{variant_id: int, available: int, price: string}>
     */
    private function buildVariantIndex($variants): array
    {
        $index = [];

        foreach ($variants as $variant) {
            $combo = $variant->attributeValues
                ->mapWithKeys(fn (AttributeValue $value) => [(int) $value->pivot->attribute_id => $value->id])
                ->all();

            $index[$this->buildSignature($combo)] = [
                'variant_id' => $variant->id,
                'available' => $variant->available(),
                'price' => $variant->price_paise->format(),
            ];
        }

        return $index;
    }

    /**
     * @param  array<int, int>  $combo
     */
    private function buildSignature(array $combo): string
    {
        ksort($combo);

        return collect($combo)
            ->map(fn (int $valueId, int $attributeId) => "{$attributeId}:{$valueId}")
            ->implode('|');
    }

    public function selectOption(int $attributeId, int $valueId): void
    {
        $this->selected[$attributeId] = $valueId;
    }

    /**
     * Whether the given attribute/value swatch should be selectable, given
     * everything else currently selected. Returns null when not enough of
     * the other attributes are chosen yet to resolve a specific variant
     * (in which case the option is never greyed out).
     */
    public function optionAvailable(int $attributeId, int $valueId): ?int
    {
        $candidate = $this->selected;
        $candidate[$attributeId] = $valueId;

        if (count($candidate) !== count($this->definingAttributes)) {
            return null;
        }

        $entry = $this->variantIndex[$this->buildSignature($candidate)] ?? null;

        return $entry['available'] ?? 0;
    }

    #[Computed]
    public function selectedVariant(): ?array
    {
        if (count($this->selected) !== count($this->definingAttributes)) {
            return null;
        }

        return $this->variantIndex[$this->buildSignature($this->selected)] ?? null;
    }

    public function addToCart(): void
    {
        $variantData = $this->selectedVariant;

        if (! $variantData || $variantData['available'] <= 0) {
            $this->addError('variant', 'This combination is currently out of stock.');

            return;
        }

        $variant = ProductVariant::findOrFail($variantData['variant_id']);
        $cart = $this->cart;

        $item = $cart->items()->where('product_variant_id', $variant->id)->first();

        if ($item) {
            $item->update(['quantity' => $item->quantity + $this->quantity]);
        } else {
            $cart->items()->create([
                'product_variant_id' => $variant->id,
                'quantity' => $this->quantity,
                'unit_price_paise' => $variant->price_paise,
                'added_at' => now(),
            ]);
        }

        $this->dispatch('cart-updated');
    }

    public function subscribeToStock(): void
    {
        $this->validate(['notifyEmail' => 'required|email']);

        $variantData = $this->selectedVariant;

        abort_unless($variantData, 422);

        StockNotification::firstOrCreate(
            [
                'product_variant_id' => $variantData['variant_id'],
                'email' => $this->notifyEmail,
                'status' => StockNotificationStatus::Pending,
            ],
            ['user_id' => auth()->id()],
        );

        $this->notifySubmitted = true;
    }

    public function render()
    {
        return view('theme::livewire.product-variant-picker');
    }
}
