<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name', 'Store') }}</title>

    @vite(app(\App\Support\ActiveTheme::class)->viteEntries())
    @livewireStyles
</head>
<body class="flex min-h-full flex-col items-center justify-center gap-6 py-12">
    <a href="{{ route('home') }}" class="text-xl font-bold tracking-tight text-gray-900">
        {{ config('app.name', 'Store') }}
    </a>

    @include('theme::partials.flash')

    <div class="w-full max-w-md rounded-lg bg-white p-8 shadow">
        {{ $slot }}
    </div>

    @livewireScripts
</body>
</html>
