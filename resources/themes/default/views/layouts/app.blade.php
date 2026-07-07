@php
    $store = app(\App\Support\StoreSettings::class);
    $siteName = $store->siteName();
    $tagline = $store->tagline();
    $logoUrl = $store->logoUrl();
    $logoDarkUrl = $store->logoDarkUrl();
    $faviconUrl = $store->faviconUrl();
    $socialLinks = $store->socialLinks();
    $announcement = $store->announcementBar();
    $pageTitle = $title ?? ($tagline !== '' ? "{$siteName} — {$tagline}" : $siteName);

    $headerMenu = \App\Models\Menu::with('items.children')->where('location', 'header')->first();
    $mobileMenu = \App\Models\Menu::with('items.children')->where('location', 'mobile')->first() ?? $headerMenu;
    $footerMenus = \App\Models\Menu::with('items.children')
        ->where('location', 'footer')
        ->orderBy('id')
        ->get()
        ->filter(fn ($menu) => $menu->items->isNotEmpty());

    $contactEmail = $store->contactEmail();
    $contactPhone = $store->contactPhone();
    $companyAddress = array_filter([
        $store->companyAddressLine1(),
        $store->companyAddressLine2(),
        trim($store->companyCity().' '.$store->companyPincode()),
    ]);
    $showContact = $store->footerShowsContact() && ($contactEmail || $contactPhone || $companyAddress !== []);
    $showNewsletter = $store->footerShowsNewsletter();
    $copyright = $store->copyrightText() !== ''
        ? $store->copyrightText()
        : '© '.now()->year.' '.$siteName.'. All rights reserved.';
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full bg-white antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    @isset($metaDescription)
        <meta name="description" content="{{ $metaDescription }}">
    @elseif ($tagline !== '')
        <meta name="description" content="{{ $tagline }}">
    @endisset
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    @if ($faviconUrl)<link rel="icon" href="{{ $faviconUrl }}">@endif

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
    @isset($metaDescription)<meta property="og:description" content="{{ $metaDescription }}">@endisset
    @isset($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endisset
    @isset($jsonLd)<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES) !!}</script>@endisset

    @vite(app(\App\Support\ActiveTheme::class)->viteEntries())
    @livewireStyles

    {{-- Admin-chosen brand colour (Appearance page) → storefront design tokens.
         Must come AFTER the compiled CSS so it overrides the theme's @theme
         default for --color-primary (equal :root specificity, later wins). --}}
    <style>
        :root {
            --color-primary: {{ $store->primaryColor() }};
            --color-primary-hover: {{ $store->primaryHover() }};
            --color-primary-foreground: {{ $store->primaryForeground() }};
        }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="flex min-h-full flex-col text-gray-900">
    @if ($announcement['enabled'])
        @if ($announcement['url'])
            <a href="{{ $announcement['url'] }}" class="block bg-primary px-4 py-2 text-center text-sm font-medium text-primary-foreground hover:bg-primary-hover">
                {{ $announcement['text'] }}
            </a>
        @else
            <p class="bg-primary px-4 py-2 text-center text-sm font-medium text-primary-foreground">
                {{ $announcement['text'] }}
            </p>
        @endif
    @endif

    <div x-data="{ mobileNavOpen: false }" @keydown.escape.window="mobileNavOpen = false">
        <header class="border-b border-gray-200">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:gap-6 lg:px-8">
                @if ($mobileMenu)
                    <button
                        type="button"
                        @click="mobileNavOpen = true"
                        class="-ml-1 inline-flex items-center justify-center rounded-md p-1.5 text-body hover:bg-surface-muted hover:text-primary md:hidden"
                        aria-label="Open menu"
                        :aria-expanded="mobileNavOpen"
                    >
                        @include('theme::partials.icon', ['name' => 'bars-3', 'class' => 'h-6 w-6'])
                    </button>
                @endif

                <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-bold tracking-tight text-heading">
                    @if ($logoUrl)
                        <picture>
                            @if ($logoDarkUrl)<source srcset="{{ $logoDarkUrl }}" media="(prefers-color-scheme: dark)">@endif
                            <img src="{{ $logoUrl }}" alt="{{ $siteName }}" class="h-8 w-auto">
                        </picture>
                    @else
                        {{ $siteName }}
                    @endif
                </a>

                @include('theme::partials.menu', ['menu' => $headerMenu, 'class' => 'hidden md:block'])

                <div class="flex flex-1 items-center justify-end gap-4">
                    <div class="hidden w-full max-w-xs sm:block">
                        <livewire:storefront.search />
                    </div>

                    @auth
                        <a href="{{ route('account.overview') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-body transition-colors hover:text-primary">
                            @include('theme::partials.icon', ['name' => 'user', 'class' => 'h-5 w-5'])
                            <span class="hidden sm:inline">Account</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-body transition-colors hover:text-primary">
                            @include('theme::partials.icon', ['name' => 'user', 'class' => 'h-5 w-5'])
                            <span class="hidden sm:inline">Sign in</span>
                        </a>
                    @endauth

                    <livewire:storefront.cart-drawer />
                </div>
            </div>

            {{-- Search gets its own row on phones so it never fights the logo for space. --}}
            <div class="border-t border-line-subtle px-4 py-2 sm:hidden">
                <livewire:storefront.search />
            </div>
        </header>

        {{-- Mobile slide-over navigation --}}
        @if ($mobileMenu)
            <div x-show="mobileNavOpen" x-cloak class="fixed inset-0 z-50 md:hidden" role="dialog" aria-modal="true" aria-label="Menu">
                <div
                    x-show="mobileNavOpen"
                    x-transition.opacity.duration.200ms
                    @click="mobileNavOpen = false"
                    class="fixed inset-0 bg-gray-900/50"
                    aria-hidden="true"
                ></div>
                <div
                    x-show="mobileNavOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="-translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="-translate-x-full"
                    class="fixed inset-y-0 left-0 flex w-full max-w-xs transform flex-col overflow-y-auto bg-surface shadow-xl"
                >
                    <div class="flex items-center justify-between border-b border-line-subtle px-4 py-4">
                        <span class="text-lg font-bold tracking-tight text-heading">{{ $siteName }}</span>
                        <button type="button" @click="mobileNavOpen = false" class="rounded-md p-1.5 text-body hover:bg-surface-muted hover:text-primary" aria-label="Close menu">
                            @include('theme::partials.icon', ['name' => 'x-mark', 'class' => 'h-6 w-6'])
                        </button>
                    </div>
                    <div class="flex-1 px-2 py-4">
                        @include('theme::partials.mobile-menu', ['menu' => $mobileMenu])
                    </div>
                    <div class="border-t border-line-subtle px-2 py-4">
                        @auth
                            <a href="{{ route('account.overview') }}" class="flex items-center gap-2 rounded-md px-3 py-2 text-base font-medium text-body hover:bg-surface-muted hover:text-primary">
                                @include('theme::partials.icon', ['name' => 'user', 'class' => 'h-5 w-5'])
                                Account
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="flex items-center gap-2 rounded-md px-3 py-2 text-base font-medium text-body hover:bg-surface-muted hover:text-primary">
                                @include('theme::partials.icon', ['name' => 'user', 'class' => 'h-5 w-5'])
                                Sign in
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        @endif
    </div>

    <x-flash />

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t border-line-subtle bg-surface-muted">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-10 lg:grid-cols-12">
                {{-- Brand column --}}
                <div class="lg:col-span-4">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-lg font-bold tracking-tight text-heading">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ $siteName }}" class="h-8 w-auto">
                        @else
                            {{ $siteName }}
                        @endif
                    </a>
                    @if ($store->footerDescription() !== '')
                        <p class="mt-3 max-w-sm text-sm text-muted">{{ $store->footerDescription() }}</p>
                    @elseif ($tagline !== '')
                        <p class="mt-3 max-w-sm text-sm text-muted">{{ $tagline }}</p>
                    @endif
                    <div class="mt-4">
                        @include('theme::partials.social-icons', ['links' => $socialLinks])
                    </div>
                </div>

                {{-- Link columns: one per footer-location menu --}}
                @if ($footerMenus->isNotEmpty() || $showContact)
                    <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-5">
                        @foreach ($footerMenus as $footerMenu)
                            @include('theme::partials.footer-menu', ['menu' => $footerMenu])
                        @endforeach

                        @if ($showContact)
                            <div>
                                <h3 class="text-sm font-semibold uppercase tracking-wider text-heading">Get in touch</h3>
                                <ul class="mt-3 space-y-2 text-sm text-body">
                                    @if ($contactEmail)
                                        <li>
                                            <a href="mailto:{{ $contactEmail }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-primary">
                                                @include('theme::partials.icon', ['name' => 'envelope', 'class' => 'h-4 w-4'])
                                                {{ $contactEmail }}
                                            </a>
                                        </li>
                                    @endif
                                    @if ($contactPhone)
                                        <li>
                                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-primary">
                                                @include('theme::partials.icon', ['name' => 'phone', 'class' => 'h-4 w-4'])
                                                {{ $contactPhone }}
                                            </a>
                                        </li>
                                    @endif
                                    @if ($companyAddress !== [])
                                        <li class="flex items-start gap-1.5">
                                            @include('theme::partials.icon', ['name' => 'map-pin', 'class' => 'mt-0.5 h-4 w-4 shrink-0'])
                                            <span>{!! implode('<br>', array_map('e', $companyAddress)) !!}</span>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Newsletter column --}}
                @if ($showNewsletter)
                    <div @class(['lg:col-span-3' => $footerMenus->isNotEmpty() || $showContact, 'lg:col-span-8' => $footerMenus->isEmpty() && ! $showContact])>
                        <livewire:storefront.newsletter-signup />
                    </div>
                @endif
            </div>

            <div class="mt-10 border-t border-line-subtle pt-6">
                <p class="text-sm text-muted">{{ $copyright }}</p>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
