<!DOCTYPE html>
<html lang="en" class="h-full bg-white antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Unsubscribed — {{ config('app.name', 'Store') }}</title>
    @vite(app(\App\Support\ActiveTheme::class)->viteEntries())
</head>
<body class="flex min-h-full flex-col text-gray-900">
    <div class="mx-auto max-w-xl px-4 py-24 text-center sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold text-gray-900">You've been unsubscribed</h1>
        <p class="mt-2 text-sm text-gray-500">You won't receive any more newsletter emails from us.</p>
        <a href="{{ route('home') }}" class="mt-6 inline-block text-sm font-medium text-gray-900 hover:underline">&larr; Back to home</a>
    </div>
</body>
</html>
