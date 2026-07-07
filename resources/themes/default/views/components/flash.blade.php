{{-- Session flash banners. `status` reads as success, `error` as danger; both
     use the semantic tokens so a theme recolours them in one place. --}}
@php
    $messages = array_filter([
        'success' => session('status'),
        'danger' => session('error'),
    ]);

    $tones = [
        'success' => 'bg-success-surface text-success-strong',
        'danger' => 'bg-danger-surface text-danger-strong',
    ];
@endphp

@foreach ($messages as $tone => $message)
    <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
        <div class="rounded-md px-4 py-3 text-sm font-medium {{ $tones[$tone] }}">
            {{ $message }}
        </div>
    </div>
@endforeach
