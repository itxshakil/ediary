@props(['target'])

{{-- Hidden until the dictation script confirms the browser supports speech recognition. --}}
<div data-dictate hidden {{ $attributes->class(['inline-flex flex-wrap items-center gap-1']) }}>
    <button
        type="button"
        id="dictate-{{ $target }}"
        data-dictate-target="{{ $target }}"
        aria-pressed="false"
        class="chip dictate-button"
    >
        <x-icon name="mic" class="size-4" />
        <span data-dictate-label>Dictate</span>
    </button>
    <x-tip label="How dictation works">
        Your browser's speech service turns speech into text. Only the text is saved.
        <a href="{{ url('/security#dictation') }}" class="underline">More about dictation</a>
    </x-tip>
    <span id="dictate-{{ $target }}-status" class="text-sm text-gray-500 dark:text-gray-400" aria-live="polite"></span>
</div>
