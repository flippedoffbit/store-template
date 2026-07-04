<!DOCTYPE html>
<html lang="en" class="h-full bg-white antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name', 'Store') }}</title>

    @vite(app(\App\Support\ActiveTheme::class)->viteEntries())
    @livewireStyles
</head>
<body class="flex min-h-full flex-col text-gray-900">
    <header class="border-b border-gray-200">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="text-lg font-bold tracking-tight">
                {{ config('app.name', 'Store') }}
            </a>

            @include('theme::partials.menu', ['menu' => \App\Models\Menu::with('items')->where('location', 'header')->first(), 'class' => 'hidden md:block'])

            <div class="flex flex-1 items-center justify-end gap-4">
                <div class="w-full max-w-xs">
                    <livewire:storefront.search />
                </div>

                @auth
                    <a href="{{ route('account.overview') }}" class="text-sm font-medium text-gray-700 hover:text-gray-900">
                        Account
                    </a>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-medium text-gray-700 hover:text-gray-900">
                        Sign in
                    </a>
                @endauth

                <livewire:storefront.cart-drawer />
            </div>
        </div>
    </header>

    @include('theme::partials.flash')

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t border-gray-200 bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            @include('theme::partials.menu', ['menu' => \App\Models\Menu::with('items')->where('location', 'footer')->first()])
            <p class="mt-6 text-sm text-gray-500">&copy; {{ now()->year }} {{ config('app.name', 'Store') }}. All rights reserved.</p>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
