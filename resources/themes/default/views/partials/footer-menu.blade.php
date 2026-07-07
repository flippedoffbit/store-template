{{--
    One footer column for a Menu: the menu's name as the heading, its items as
    a vertical link list (children rendered inline after their parent —
    footer menus are effectively flat).

    Usage: @include('theme::partials.footer-menu', ['menu' => $menu])
--}}
@if ($menu && $menu->items->isNotEmpty())
    <nav aria-label="{{ $menu->name }}">
        <h3 class="text-sm font-semibold uppercase tracking-wider text-heading">{{ $menu->name }}</h3>
        <ul class="mt-3 space-y-2">
            @foreach ($menu->items->whereNull('parent_id')->sortBy('sort_order') as $item)
                <li>
                    <a href="{{ $item->resolvedUrl() }}" class="inline-flex items-center gap-1.5 text-sm text-body transition-colors hover:text-primary">
                        @if (! empty($item->icon))@svg($item->icon, 'h-4 w-4')@endif
                        {{ $item->label }}
                    </a>
                </li>
                @foreach ($item->children->sortBy('sort_order') as $child)
                    <li>
                        <a href="{{ $child->resolvedUrl() }}" class="inline-flex items-center gap-1.5 text-sm text-body transition-colors hover:text-primary">
                            @if (! empty($child->icon))@svg($child->icon, 'h-4 w-4')@endif
                            {{ $child->label }}
                        </a>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </nav>
@endif
