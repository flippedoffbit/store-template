{{--
    Renders a Menu's top-level items (each with its immediate children as a
    dropdown). Usage: @include('theme::partials.menu', ['menu' => $menu, 'class' => '...'])
--}}
@if ($menu)
    <nav @class([$class ?? ''])>
        <ul class="flex flex-wrap items-center gap-6">
            @foreach ($menu->items->whereNull('parent_id')->sortBy('sort_order') as $item)
                <li class="relative group">
                    <a href="{{ $item->resolvedUrl() }}" class="text-sm font-medium text-gray-700 hover:text-gray-900">
                        {{ $item->label }}
                    </a>
                    @if ($item->children->isNotEmpty())
                        <ul class="absolute left-0 top-full hidden min-w-40 rounded-md border border-gray-200 bg-white py-2 shadow-lg group-hover:block">
                            @foreach ($item->children->sortBy('sort_order') as $child)
                                <li>
                                    <a href="{{ $child->resolvedUrl() }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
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
