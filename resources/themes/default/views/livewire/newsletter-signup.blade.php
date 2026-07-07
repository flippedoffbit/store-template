<div>
    <h3 class="text-sm font-semibold uppercase tracking-wider text-heading">Stay in the loop</h3>
    <p class="mt-3 text-sm text-muted">New arrivals, offers and news — straight to your inbox.</p>

    @if ($subscribed)
        <p class="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-success-strong">
            @include('theme::partials.icon', ['name' => 'check-circle', 'class' => 'h-5 w-5'])
            Thanks for subscribing!
        </p>
    @else
        <form wire:submit.prevent="subscribe" class="mt-4 flex gap-2">
            <label for="footer-newsletter-email" class="sr-only">Email address</label>
            <input
                id="footer-newsletter-email"
                type="email"
                wire:model="email"
                placeholder="you@example.com"
                class="w-full min-w-0 rounded-md border border-line bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
            >
            <button type="submit" class="shrink-0 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary-hover">
                Subscribe
            </button>
        </form>
        @error('email')
            <p class="mt-2 text-sm text-danger">{{ $message }}</p>
        @enderror
    @endif
</div>
