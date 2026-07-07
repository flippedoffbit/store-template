<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold text-heading">Blog</h1>

    @if ($this->categories->isNotEmpty())
        <div class="mt-6 flex flex-wrap items-center gap-2">
            <button
                type="button"
                wire:click="$set('category', '')"
                @class([
                    'rounded-full px-3 py-1 text-sm font-medium transition-colors',
                    'bg-primary text-primary-foreground' => $category === '',
                    'bg-surface-muted text-body hover:text-primary' => $category !== '',
                ])
            >
                All posts
            </button>
            @foreach ($this->categories as $cat)
                <button
                    type="button"
                    wire:click="$set('category', '{{ $cat->slug }}')"
                    @class([
                        'rounded-full px-3 py-1 text-sm font-medium transition-colors',
                        'bg-primary text-primary-foreground' => $category === $cat->slug,
                        'bg-surface-muted text-body hover:text-primary' => $category !== $cat->slug,
                    ])
                >
                    {{ $cat->name }}
                </button>
            @endforeach
        </div>
    @endif

    <div class="mt-8 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($this->posts as $post)
            <article class="flex flex-col overflow-hidden rounded-lg border border-line-subtle bg-surface shadow-sm">
                <a href="{{ route('blog.show', $post) }}" class="block">
                    @if ($post->featured_image_path)
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::url($post->featured_image_path) }}"
                            alt="{{ $post->title }}"
                            class="aspect-[16/9] w-full object-cover"
                            loading="lazy"
                        >
                    @else
                        <div class="flex aspect-[16/9] w-full items-center justify-center bg-surface-muted">
                            @include('theme::partials.icon', ['name' => 'newspaper', 'class' => 'h-10 w-10 text-muted'])
                        </div>
                    @endif
                </a>
                <div class="flex flex-1 flex-col p-5">
                    @if ($post->published_at)
                        <time datetime="{{ $post->published_at->toDateString() }}" class="text-xs text-muted">
                            {{ $post->published_at->format('j M Y') }}
                        </time>
                    @endif
                    <h2 class="mt-1 text-lg font-semibold text-heading">
                        <a href="{{ route('blog.show', $post) }}" class="transition-colors hover:text-primary">{{ $post->title }}</a>
                    </h2>
                    @if ($post->excerpt)
                        <p class="mt-2 line-clamp-3 text-sm text-body">{{ $post->excerpt }}</p>
                    @endif
                    <div class="mt-auto pt-4">
                        <a href="{{ route('blog.show', $post) }}" class="inline-flex items-center gap-1 text-sm font-medium text-primary hover:text-primary-hover">
                            Read more
                            @include('theme::partials.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4', 'pack' => 'mini'])
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <p class="col-span-full text-sm text-muted">No posts published yet — check back soon.</p>
        @endforelse
    </div>

    <div class="mt-10">
        {{ $this->posts->links() }}
    </div>
</div>
