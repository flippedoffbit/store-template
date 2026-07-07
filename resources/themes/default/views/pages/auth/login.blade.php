<div>
    <h1 class="text-2xl font-bold text-gray-900">Sign in</h1>
    <p class="mt-2 text-sm text-gray-500">Welcome back. Please enter your details.</p>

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
            <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
            <input wire:model="password" type="password" id="password" autocomplete="current-password"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input wire:model="remember" type="checkbox"
                    class="rounded border-gray-300 text-gray-900 shadow-sm focus:border-gray-900 focus:ring-gray-900">
                Remember me
            </label>

            <a href="{{ route('password.request') }}" class="text-sm text-gray-600 hover:text-gray-900 underline">
                Forgot your password?
            </a>
        </div>

        <button type="submit"
            class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover w-full">
            Sign in
        </button>
    </form>

    <p class="mt-6 text-sm text-gray-600">
        Don't have an account?
        <a href="{{ route('register') }}" class="text-gray-900 hover:text-gray-700 underline">Create one</a>
    </p>
</div>
