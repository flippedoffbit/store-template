<div>
    @foreach ($definingAttributes as $entry)
        <div class="mb-4">
            <p class="text-sm font-medium text-gray-700">{{ $entry['attribute_name'] }}</p>

            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($entry['values'] as $value)
                    @php
                        $isSelected = ($selected[$entry['attribute_id']] ?? null) === $value['id'];
                        $available = $this->optionAvailable($entry['attribute_id'], $value['id']);
                        $isDisabled = $available !== null && $available <= 0;
                    @endphp

                    @if ($entry['attribute_type'] === 'color')
                        <button
                            type="button"
                            wire:click="selectOption({{ $entry['attribute_id'] }}, {{ $value['id'] }})"
                            @disabled($isDisabled)
                            title="{{ $value['label'] }}"
                            class="h-8 w-8 rounded-full border-2 {{ $isSelected ? 'border-gray-900' : 'border-gray-200' }} {{ $isDisabled ? 'cursor-not-allowed opacity-30' : '' }}"
                            style="background-color: {{ $value['color_hex'] ?? '#d1d5db' }}"
                        ></button>
                    @elseif ($entry['attribute_type'] === 'image' && $value['image_path'])
                        <button
                            type="button"
                            wire:click="selectOption({{ $entry['attribute_id'] }}, {{ $value['id'] }})"
                            @disabled($isDisabled)
                            title="{{ $value['label'] }}"
                            class="h-12 w-12 overflow-hidden rounded-md border-2 {{ $isSelected ? 'border-gray-900' : 'border-gray-200' }} {{ $isDisabled ? 'cursor-not-allowed opacity-30' : '' }}"
                        >
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($value['image_path']) }}" alt="{{ $value['label'] }}" class="h-full w-full object-cover">
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="selectOption({{ $entry['attribute_id'] }}, {{ $value['id'] }})"
                            @disabled($isDisabled)
                            class="inline-flex items-center rounded-full border px-3 py-1 text-sm font-medium
                                {{ $isSelected ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300 bg-white text-gray-800' }}
                                {{ $isDisabled ? 'cursor-not-allowed opacity-40' : '' }}"
                        >
                            {{ $value['label'] }}
                        </button>
                    @endif
                @endforeach
            </div>
        </div>
    @endforeach

    <div class="mt-4">
        @if ($this->selectedVariant)
            <p class="text-xl font-semibold text-gray-900">{{ $this->selectedVariant['price'] }}</p>

            @if ($this->selectedVariant['available'] <= 0)
                <span class="mt-2 inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800">Sold out</span>

                <div class="mt-3">
                    @if ($notifySubmitted)
                        <p class="text-sm text-green-700">We'll email you when it's back in stock.</p>
                    @else
                        <p class="text-sm text-gray-700">Notify me when back in stock:</p>
                        <div class="mt-2 flex gap-2">
                            <label for="notify-email" class="sr-only">Email</label>
                            <input id="notify-email" type="email" wire:model="notifyEmail" placeholder="you@example.com" class="w-full max-w-xs rounded-md border border-gray-300 px-3 py-2 text-sm">
                            <button type="button" wire:click="subscribeToStock" class="inline-flex items-center justify-center rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50">
                                Notify me
                            </button>
                        </div>
                        @error('notifyEmail')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            @else
                <p class="mt-1 text-xs text-gray-500">{{ $this->selectedVariant['available'] }} in stock</p>
            @endif
        @else
            <p class="text-sm text-gray-500">Select all options to see price &amp; availability.</p>
        @endif
    </div>

    @error('variant')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror

    <div class="mt-4 flex items-center gap-3">
        <label for="picker-quantity" class="sr-only">Quantity</label>
        <input id="picker-quantity" type="number" min="1" wire:model="quantity" class="w-20 rounded-md border border-gray-300 px-3 py-2 text-sm">

        <button
            type="button"
            wire:click="addToCart"
            @disabled(! $this->selectedVariant || $this->selectedVariant['available'] <= 0)
            class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-50"
        >
            Add to cart
        </button>
    </div>
</div>
