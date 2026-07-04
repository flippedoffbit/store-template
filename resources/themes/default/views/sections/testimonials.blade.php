@php
    $settings = $section->settings ?? [];
    $limit = (int) ($settings['testimonials_limit'] ?? 6);

    $testimonials = \App\Models\Testimonial::where('is_active', true)
        ->orderBy('sort_order')
        ->limit($limit)
        ->get();
@endphp

@if ($testimonials->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <h2 class="text-lg font-semibold text-gray-900">{{ $settings['testimonials_heading'] ?? $section->title ?? 'What our customers say' }}</h2>

        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($testimonials as $testimonial)
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-sm text-gray-700">&ldquo;{{ $testimonial->body }}&rdquo;</p>
                    <p class="mt-4 text-sm font-medium text-gray-900">{{ $testimonial->author }}</p>
                    @if ($testimonial->role)
                        <p class="text-xs text-gray-500">{{ $testimonial->role }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
