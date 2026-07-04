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
                <a href="{{ route('category.show', $category->slug) }}" class="rounded-lg border border-gray-200 bg-white p-6 text-center shadow-sm hover:shadow-md">
                    <p class="text-sm font-medium text-gray-900">{{ $category->name }}</p>
                </a>
            @endforeach
        </div>
    </section>
@endif
