<div>
    <h1 class="text-2xl font-bold text-gray-900">Reset password</h1>
    <p class="mt-2 text-sm text-gray-500">Choose a new password for your account.</p>

    @if ($error)
        <div class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
            {{ $error }}
        </div>
    @endif

    <form wire:submit="submit" class="mt-6 space-y-4">
        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input wire:model="email" type="email" id="email" autocomplete="email"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
            @error('email')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-gray-700 mb-1">New password</label>
            <input wire:model="password" type="password" id="password" autocomplete="new-password"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm new password</label>
            <input wire:model="password_confirmation" type="password" id="password_confirmation" autocomplete="new-password"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
            @error('password_confirmation')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
            class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover w-full">
            Reset password
        </button>
    </form>
</div>
