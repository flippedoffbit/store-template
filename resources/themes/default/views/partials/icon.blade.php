{{--
    Renders a heroicon in the storefront's configured icon style (outline,
    solid or mini — Appearance → "Storefront icon style"). Pass the base
    heroicon name (without the `-o-`/`-s-`/`-m-` variant prefix).

    Usage:
        @include('theme::partials.icon', ['name' => 'shopping-bag', 'class' => 'h-6 w-6'])

    Optionally pass `pack` ('outline'|'solid'|'mini') to override the global setting.
--}}
@php
    $iconPack = $pack ?? app(\App\Support\StoreSettings::class)->iconPack();
    $variant = match ($iconPack) {
        'solid' => 's',
        'mini' => 'm',
        default => 'o',
    };
@endphp
@svg("heroicon-{$variant}-{$name}", $class ?? 'h-6 w-6')
