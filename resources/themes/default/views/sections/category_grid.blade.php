@php
    $settings = $section->settings ?? [];
    $columns = (int) ($settings['category_grid_columns'] ?? 4);
    $ids = $settings['category_grid_category_ids'] ?? [];

    // Same story as featured_products: the demo data seeds an empty ids
    // array, so fall back to the root categories rather than rendering
    // nothing.
    $categories = ! empty($ids)
        ? \App\Models\Category::query()->whereIn('id', $ids)->where('is_active', true)->get()
        : \App\Models\Category::query()->whereNull('parent_id')->where('is_active', true)->orderBy('sort_order')->get();

    $columnsClass = match (true) {
        $columns >= 5 => 'sm:grid-cols-3 lg:grid-cols-5',
        $columns === 4 => 'sm:grid-cols-2 lg:grid-cols-4',
        $columns === 3 => 'sm:grid-cols-3',
        default => 'sm:grid-cols-2',
    };
@endphp

@if ($categories->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <h2 class="text-lg font-semibold text-gray-900">{{ $settings['category_grid_heading'] ?? $section->title ?? 'Shop by Category' }}</h2>

        <div class="mt-6 grid grid-cols-2 gap-6 {{ $columnsClass }}">
            @foreach ($categories as $category)
                <a href="{{ route('category.show', $category->slug) }}" class="group relative block overflow-hidden rounded-lg bg-gray-100 shadow-sm transition hover:shadow-md">
                    @if ($category->image_path)
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::url($category->image_path) }}"
                            alt="{{ $category->name }}"
                            class="aspect-[4/5] w-full object-cover transition duration-300 group-hover:scale-105"
                        >
                    @else
                        <div class="aspect-[4/5] w-full bg-gray-200"></div>
                    @endif
                    <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent p-4 text-sm font-semibold text-white">
                        {{ $category->name }}
                    </span>
                </a>
            @endforeach
        </div>
    </section>
@endif
