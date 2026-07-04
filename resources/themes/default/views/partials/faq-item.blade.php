<div x-data="{ open: false }" class="rounded-lg border border-gray-200 bg-white shadow-sm">
    <button
        type="button"
        @click="open = ! open"
        class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-medium text-gray-900"
    >
        <span>{{ $faq->question }}</span>
        <span x-text="open ? '−' : '+'" class="ml-4 text-gray-400"></span>
    </button>

    <div x-show="open" x-cloak style="display: none;" class="border-t border-gray-200 px-4 py-3 text-sm text-gray-500">
        {{ $faq->answer }}
    </div>
</div>
