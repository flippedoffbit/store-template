{{-- Panel footer: reflects the store's own identity (company name from the
     settings table) plus the app version, rendered via the FOOTER render hook
     registered in App\Providers\Filament\AdminPanelProvider. --}}
@php
    $company = app(\App\Support\StoreSettings::class)->companyName();
@endphp

<div class="fi-footer flex items-center justify-center gap-x-1 px-6 py-4 text-xs text-gray-500 dark:text-gray-400">
    <span>&copy; {{ now()->year }} {{ $company }}.</span>
    <span class="hidden sm:inline">All rights reserved.</span>
    <span aria-hidden="true">&middot;</span>
    <span>{{ config('app.name') }}</span>
    <span aria-hidden="true">&middot;</span>
    <span>Laravel v{{ app()->version() }}</span>
</div>
