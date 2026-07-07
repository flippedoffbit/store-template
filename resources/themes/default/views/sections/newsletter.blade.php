@php
    $settings = $section->settings ?? [];
@endphp

<section class="border-t border-gray-200 bg-gray-50">
    <div class="mx-auto max-w-7xl px-4 py-12 text-center sm:px-6 lg:px-8">
        <h2 class="text-lg font-semibold text-gray-900">{{ $settings['newsletter_heading'] ?? $section->title ?? 'Stay in the loop' }}</h2>

        @if (! empty($settings['newsletter_subheading']))
            <p class="mt-2 text-sm text-gray-500">{{ $settings['newsletter_subheading'] }}</p>
        @endif

        <form wire:submit.prevent="subscribeToNewsletter" class="mx-auto mt-6 flex max-w-md gap-2">
            <label for="newsletter-email" class="sr-only">Email address</label>
            <input
                id="newsletter-email"
                type="email"
                wire:model="newsletterEmail"
                placeholder="{{ $settings['newsletter_placeholder_text'] ?? 'you@example.com' }}"
                class="w-full rounded-md border border-gray-300 px-4 py-2 text-sm focus:border-gray-500 focus:outline-none focus:ring-1 focus:ring-gray-500"
            >
            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover">
                Subscribe
            </button>
        </form>

        @error('newsletterEmail')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</section>
