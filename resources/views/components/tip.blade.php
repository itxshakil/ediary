{{-- Helpful but secondary: a small button that opens the explanation, so it works by touch and keyboard too. --}}
@props(['label'])

@php($id = 'tip-' . Str::random(6))
<span {{ $attributes->class(['inline-flex align-middle']) }}>
    <button type="button" class="tip-button" popovertarget="{{ $id }}" aria-label="{{ $label }}">
        <x-icon name="info" class="size-4" />
    </button>
    <span id="{{ $id }}" popover class="sheet text-sm font-normal text-gray-700 dark:text-gray-200">{{ $slot }}</span>
</span>
