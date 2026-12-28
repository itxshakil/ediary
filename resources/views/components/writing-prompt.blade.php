{{-- An idea to write about, for the entry form. Behaviour lives in resources/js/modules/writing-prompt.js. --}}
@props(['id', 'title' => 'title', 'entry' => 'entry'])

@php
    $prompts = config('prompts.daily');
    $today = now(auth()->user()?->localTimezone() ?? config('app.user_timezone'));
    $index = $today->dayOfYear % count($prompts);
@endphp

<div
    id="{{ $id }}"
    popover
    class="sheet"
    data-writing-prompt
    data-prompts='@json($prompts)'
    data-index="{{ $index }}"
    data-title-field="{{ $title }}"
    data-entry-field="{{ $entry }}"
>
    <p class="text-sm font-semibold">Need an idea?</p>
    <p class="mt-2 min-h-12 text-gray-700 dark:text-gray-200" data-prompt-text>{{ $prompts[$index] }}</p>
    <p class="sr-only" role="status" data-prompt-spoken></p>
    <div class="mt-3 flex gap-2">
        <x-button size="sm" variant="secondary" data-prompt-use>Use this prompt</x-button>
        <x-button size="sm" variant="ghost" data-prompt-next>Show another</x-button>
    </div>

    <p class="mt-5 text-sm font-semibold">Or start with a shape</p>
    <div class="chip-row mt-2">
        @foreach (config('prompts.starters') as $label => $starter)
            <button type="button" class="chip" data-starter="{{ $starter }}" data-starter-title="{{ $label }}">
                {{ $label }}
            </button>
        @endforeach
    </div>
</div>
