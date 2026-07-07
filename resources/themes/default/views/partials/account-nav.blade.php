@php
    $links = [
        ['route' => 'account.overview', 'label' => 'Overview', 'active' => request()->routeIs('account.overview')],
        ['route' => 'account.orders', 'label' => 'Orders', 'active' => request()->routeIs('account.orders*')],
        ['route' => 'account.profile', 'label' => 'Profile', 'active' => request()->routeIs('account.profile')],
        ['route' => 'account.addresses', 'label' => 'Addresses', 'active' => request()->routeIs('account.addresses')],
        ['route' => 'account.wishlist', 'label' => 'Wishlist', 'active' => request()->routeIs('account.wishlist')],
        ['route' => 'account.referrals', 'label' => 'Refer a friend', 'active' => request()->routeIs('account.referrals')],
    ];
@endphp

<nav class="space-y-1">
    @foreach ($links as $link)
        <a
            href="{{ route($link['route']) }}"
            class="block rounded-md px-3 py-2 text-sm font-medium {{ $link['active'] ? 'bg-primary text-primary-foreground' : 'text-body hover:bg-surface-muted' }}"
        >
            {{ $link['label'] }}
        </a>
    @endforeach

    <form method="POST" action="{{ route('account.logout') }}">
        @csrf
        <button type="submit" class="block w-full rounded-md px-3 py-2 text-left text-sm font-medium text-gray-700 hover:bg-gray-50">
            Sign out
        </button>
    </form>
</nav>
