<div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold">Frequently asked questions</h1>

    @if ($faqs->isEmpty())
        <p class="mt-4 text-sm text-gray-500">No FAQs are available right now.</p>
    @elseif ($grouped)
        <div class="mt-6 space-y-8">
            @foreach ($grouped as $category => $categoryFaqs)
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">{{ $category }}</h2>
                    <div class="mt-3 space-y-3">
                        @foreach ($categoryFaqs as $faq)
                            @include('theme::partials.faq-item', ['faq' => $faq])
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($faqs as $faq)
                @include('theme::partials.faq-item', ['faq' => $faq])
            @endforeach
        </div>
    @endif
</div>
