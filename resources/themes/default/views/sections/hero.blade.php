@php
    $settings = $section->settings ?? [];
@endphp

<section
    class="bg-gray-900 bg-cover bg-center text-white"
    @if (! empty($settings['hero_image_path']))
        style="background-image: linear-gradient(rgba(17,24,39,.55), rgba(17,24,39,.55)), url('{{ \Illuminate\Support\Facades\Storage::url($settings['hero_image_path']) }}');"
    @endif
>
    <div class="mx-auto max-w-7xl px-4 py-20 text-center sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold sm:text-4xl">{{ $settings['hero_heading'] ?? $section->title }}</h1>

        @if (! empty($settings['hero_subheading']))
            <p class="mt-4 text-lg text-gray-200">{{ $settings['hero_subheading'] }}</p>
        @endif

        @if (! empty($settings['hero_cta_label']) && ! empty($settings['hero_cta_url']))
            <a
                href="{{ $settings['hero_cta_url'] }}"
                class="mt-8 inline-flex items-center justify-center rounded-md bg-white px-6 py-3 text-sm font-semibold text-gray-900 hover:bg-gray-100"
            >
                {{ $settings['hero_cta_label'] }}
            </a>
        @endif
    </div>
</section>
