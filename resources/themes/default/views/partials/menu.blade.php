{{--
    Renders a Menu's top-level items (each with its immediate children as a
    dropdown). Usage: @include('theme::partials.menu', ['menu' => $menu, 'class' => '...'])
--}}
@if ($menu)
    <nav @class([$class ?? ''])>
        <ul class="flex flex-wrap items-center gap-6">
            @foreach ($menu->items->whereNull('parent_id')->sortBy('sort_order') as $item)
                <li class="relative group">
                    <a href="{{ $item->resolvedUrl() }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-body transition-colors hover:text-primary">
                        @if (! empty($item->icon))@svg($item->icon, 'h-4 w-4')@endif
                        {{ $item->label }}
                    </a>
                    @if ($item->children->isNotEmpty())
                        <ul class="absolute left-0 top-full hidden min-w-40 rounded-md border border-line-subtle bg-surface py-2 shadow-lg group-hover:block">
                            @foreach ($item->children->sortBy('sort_order') as $child)
                                <li>
                                    <a href="{{ $child->resolvedUrl() }}" class="flex items-center gap-1.5 px-4 py-2 text-sm text-body hover:bg-surface-muted hover:text-primary">
                                        @if (! empty($child->icon))@svg($child->icon, 'h-4 w-4')@endif
                                        {{ $child->label }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
@endif
