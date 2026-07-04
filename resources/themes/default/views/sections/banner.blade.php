@php
    $settings = $section->settings ?? [];
@endphp

@if (! empty($settings['banner_image_path']) || ! empty($settings['banner_heading']))
    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ $settings['banner_link_url'] ?? '#' }}" class="block overflow-hidden rounded-lg border border-gray-200 bg-gray-100">
            @if (! empty($settings['banner_image_path']))
                <img
                    src="{{ \Illuminate\Support\Facades\Storage::url($settings['banner_image_path']) }}"
                    alt="{{ $settings['banner_heading'] ?? '' }}"
                    class="h-48 w-full object-cover sm:h-64"
                >
            @endif

            @if (! empty($settings['banner_heading']))
                <div class="bg-gray-900/80 p-6 text-center text-xl font-semibold text-white">
                    {{ $settings['banner_heading'] }}
                </div>
            @endif
        </a>
    </section>
@endif
