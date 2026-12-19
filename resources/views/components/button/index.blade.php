@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'disabled' => false,
])

@php
    $classes = [
        'relative inline-flex shrink-0 items-center justify-center gap-2 rounded-full font-medium whitespace-nowrap select-none',
        'press busy disabled:pointer-events-none disabled:opacity-60',
        match ($variant) {
            'secondary' => 'border border-gray-200 bg-white text-gray-800 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700',
            'ghost' => 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800',
            'danger' => 'bg-red-600 text-white shadow-sm hover:bg-red-700',
            default => 'bg-primary-600 text-white shadow-sm hover:bg-primary-700',
        },
        match ($size) {
            'sm' => 'min-h-9 px-3.5 text-sm [--button-height:2.25rem]',
            'lg' => 'min-h-12 px-6 text-base [--button-height:3rem]',
            'icon' => 'size-10 [--button-height:2.5rem]',
            default => 'min-h-10 px-5 text-sm [--button-height:2.5rem]',
        },
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->class($classes) }}>
        <span class="inline-flex items-center gap-2">{{ $slot }}</span>
    </button>
@endif
