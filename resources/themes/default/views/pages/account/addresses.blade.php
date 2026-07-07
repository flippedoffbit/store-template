<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="lg:grid lg:grid-cols-4 lg:gap-8">
        <div class="lg:col-span-1">
            @include('theme::partials.account-nav')
        </div>

        <div class="mt-8 lg:col-span-3 lg:mt-0">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold">Addresses</h1>

                @unless ($showForm)
                    <button type="button" wire:click="addNew" class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover">
                        Add address
                    </button>
                @endunless
            </div>

            @if ($showForm)
                <div class="mt-4 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">{{ $editingId ? 'Edit address' : 'New address' }}</h2>

                    <form wire:submit="save" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Label</label>
                            <input type="text" wire:model="label" placeholder="Home, Work, ..." class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('label')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Full name</label>
                            <input type="text" wire:model="name" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Address line 1</label>
                            <input type="text" wire:model="line1" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('line1')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Address line 2</label>
                            <input type="text" wire:model="line2" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('line2')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">City</label>
                            <input type="text" wire:model="city" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('city')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">State</label>
                            <input type="text" wire:model="state" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('state')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">State code</label>
                            <input type="text" wire:model="state_code" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('state_code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Pincode</label>
                            <input type="text" wire:model="pincode" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('pincode')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Country</label>
                            <input type="text" wire:model="country" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('country')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Phone</label>
                            <input type="text" wire:model="phone" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">GSTIN</label>
                            <input type="text" wire:model="gstin" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                            @error('gstin')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="flex items-center gap-3 sm:col-span-2">
                            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover">
                                Save address
                            </button>
                            <button type="button" wire:click="cancel" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                @forelse ($addresses as $address)
                    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-gray-900">{{ $address->label ?: 'Address' }}</p>
                            <div class="flex gap-2">
                                @if ($address->is_default_billing)
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">Default billing</span>
                                @endif
                                @if ($address->is_default_shipping)
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">Default shipping</span>
                                @endif
                            </div>
                        </div>

                        <p class="mt-2 text-sm text-gray-500">
                            {{ $address->name }}<br>
                            {{ $address->line1 }}<br>
                            @if ($address->line2)
                                {{ $address->line2 }}<br>
                            @endif
                            {{ $address->city }}, {{ $address->state }} {{ $address->pincode }}<br>
                            {{ $address->country }}
                            @if ($address->phone)
                                <br>{{ $address->phone }}
                            @endif
                        </p>

                        <div class="mt-4 flex flex-wrap items-center gap-3 text-sm">
                            <button type="button" wire:click="edit({{ $address->id }})" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-900 hover:bg-gray-50">
                                Edit
                            </button>

                            @unless ($address->is_default_billing)
                                <button type="button" wire:click="makeDefaultBilling({{ $address->id }})" class="font-medium text-gray-700 hover:text-gray-900">
                                    Set as default billing
                                </button>
                            @endunless

                            @unless ($address->is_default_shipping)
                                <button type="button" wire:click="makeDefaultShipping({{ $address->id }})" class="font-medium text-gray-700 hover:text-gray-900">
                                    Set as default shipping
                                </button>
                            @endunless

                            <button type="button" wire:click="delete({{ $address->id }})" wire:confirm="Delete this address?" class="text-red-600 hover:text-red-800 text-sm font-medium">
                                Delete
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:col-span-2">
                        <p class="text-sm text-gray-500">You haven't saved any addresses yet.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
