{{--
    Vertical nav list for the mobile slide-over drawer. Items with children
    render as an Alpine-toggled disclosure group.

    Usage: @include('theme::partials.mobile-menu', ['menu' => $menu])
--}}
@if ($menu)
    <nav aria-label="Mobile navigation">
        <ul class="space-y-1">
            @foreach ($menu->items->whereNull('parent_id')->sortBy('sort_order') as $item)
                @if ($item->children->isEmpty())
                    <li>
                        <a href="{{ $item->resolvedUrl() }}" class="flex items-center gap-2 rounded-md px-3 py-2 text-base font-medium text-body hover:bg-surface-muted hover:text-primary">
                            @if (! empty($item->icon))@svg($item->icon, 'h-5 w-5')@endif
                            {{ $item->label }}
                        </a>
                    </li>
                @else
                    <li x-data="{ open: false }">
                        <button type="button" @click="open = !open" class="flex w-full items-center justify-between rounded-md px-3 py-2 text-base font-medium text-body hover:bg-surface-muted hover:text-primary" :aria-expanded="open">
                            <span class="flex items-center gap-2">
                                @if (! empty($item->icon))@svg($item->icon, 'h-5 w-5')@endif
                                {{ $item->label }}
                            </span>
                            @include('theme::partials.icon', ['name' => 'chevron-down', 'class' => 'h-4 w-4 transition-transform', 'pack' => 'mini'])
                        </button>
                        <ul x-show="open" x-collapse.duration.150ms class="mt-1 space-y-1 border-l border-line-subtle pl-4" x-cloak>
                            <li>
                                <a href="{{ $item->resolvedUrl() }}" class="block rounded-md px-3 py-2 text-sm text-body hover:bg-surface-muted hover:text-primary">
                                    All {{ $item->label }}
                                </a>
                            </li>
                            @foreach ($item->children->sortBy('sort_order') as $child)
                                <li>
                                    <a href="{{ $child->resolvedUrl() }}" class="flex items-center gap-2 rounded-md px-3 py-2 text-sm text-body hover:bg-surface-muted hover:text-primary">
                                        @if (! empty($child->icon))@svg($child->icon, 'h-4 w-4')@endif
                                        {{ $child->label }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endif
            @endforeach
        </ul>
    </nav>
@endif
