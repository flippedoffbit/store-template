@php
    $classes = match ($status) {
        \App\Enums\OrderStatus::Pending, \App\Enums\OrderStatus::AwaitingPayment => 'bg-yellow-50 text-yellow-800',
        \App\Enums\OrderStatus::Paid, \App\Enums\OrderStatus::Processing => 'bg-blue-50 text-blue-800',
        \App\Enums\OrderStatus::Shipped => 'bg-indigo-50 text-indigo-800',
        \App\Enums\OrderStatus::Delivered => 'bg-green-50 text-green-800',
        \App\Enums\OrderStatus::Cancelled => 'bg-gray-100 text-gray-800',
        \App\Enums\OrderStatus::Refunded, \App\Enums\OrderStatus::PartiallyRefunded => 'bg-red-50 text-red-800',
        default => 'bg-gray-100 text-gray-800',
    };

    $label = str($status->value)->replace('_', ' ')->title();
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $classes }}">
    {{ $label }}
</span>
