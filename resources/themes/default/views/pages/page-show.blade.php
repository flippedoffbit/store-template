<div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-bold text-gray-900">{{ $page->title }}</h1>

    <div class="prose prose-gray mt-6 max-w-none">
        @php $blocks = $page->content; @endphp

        @if (is_array($blocks) && count($blocks) > 0)
            @foreach ($blocks as $block)
                @if (is_string($block))
                    <p>{{ $block }}</p>
                @elseif (is_array($block) && isset($block['content']) && is_string($block['content']))
                    <p>{{ $block['content'] }}</p>
                @elseif (is_array($block) && isset($block['text']) && is_string($block['text']))
                    <p>{{ $block['text'] }}</p>
                @endif
            @endforeach
        @else
            <p class="text-gray-500">This page has no content yet.</p>
        @endif
    </div>
</div>
