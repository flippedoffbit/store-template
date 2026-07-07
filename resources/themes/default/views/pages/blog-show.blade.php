<div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
    <nav aria-label="Breadcrumb" class="text-sm text-muted">
        <a href="{{ route('blog.index') }}" class="transition-colors hover:text-primary">Blog</a>
        <span class="mx-1">/</span>
        <span class="text-body">{{ $post->title }}</span>
    </nav>

    <article>
        <header class="mt-6">
            <h1 class="text-3xl font-bold tracking-tight text-heading">{{ $post->title }}</h1>
            <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                @if ($post->published_at)
                    <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time>
                @endif
                @if ($post->author)
                    <span>·</span>
                    <span>{{ $post->author->name }}</span>
                @endif
                @foreach ($post->categories as $cat)
                    <a href="{{ route('blog.index', ['category' => $cat->slug]) }}" class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-medium text-body hover:text-primary">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>
        </header>

        @if ($post->featured_image_path)
            <img
                src="{{ \Illuminate\Support\Facades\Storage::url($post->featured_image_path) }}"
                alt="{{ $post->title }}"
                class="mt-8 aspect-[16/9] w-full rounded-lg object-cover"
            >
        @endif

        <div class="prose prose-gray mt-8 max-w-none">
            {!! $post->content !!}
        </div>

        @if ($post->tags->isNotEmpty())
            <div class="mt-8 flex flex-wrap gap-2 border-t border-line-subtle pt-6">
                @foreach ($post->tags as $tag)
                    <span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-medium text-body">#{{ $tag->name }}</span>
                @endforeach
            </div>
        @endif
    </article>

    @if ($this->relatedPosts->isNotEmpty())
        <section class="mt-12 border-t border-line-subtle pt-8">
            <h2 class="text-lg font-semibold text-heading">Keep reading</h2>
            <ul class="mt-4 space-y-4">
                @foreach ($this->relatedPosts as $related)
                    <li>
                        <a href="{{ route('blog.show', $related) }}" class="group flex items-baseline justify-between gap-4">
                            <span class="font-medium text-body transition-colors group-hover:text-primary">{{ $related->title }}</span>
                            @if ($related->published_at)
                                <time datetime="{{ $related->published_at->toDateString() }}" class="shrink-0 text-sm text-muted">
                                    {{ $related->published_at->format('j M Y') }}
                                </time>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
