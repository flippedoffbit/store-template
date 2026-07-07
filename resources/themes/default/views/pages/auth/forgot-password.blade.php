<div>
    <h1 class="text-2xl font-bold text-gray-900">Forgot password</h1>
    <p class="mt-2 text-sm text-gray-500">Enter your email and we'll send you a link to reset your password.</p>

    @if ($status)
        <div class="mt-6 rounded-md bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
            {{ $status }}
        </div>
    @else
        <form wire:submit="submit" class="mt-6 space-y-4">
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input wire:model="email" type="email" id="email" autocomplete="email"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover w-full">
                Email password reset link
            </button>
        </form>
    @endif

    <p class="mt-6 text-sm text-gray-600">
        <a href="{{ route('login') }}" class="text-gray-900 hover:text-gray-700 underline">Back to sign in</a>
    </p>
</div>
