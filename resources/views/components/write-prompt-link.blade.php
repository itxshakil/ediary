{{-- Opens a new entry with the prompt as its title; guests get the version that needs no account. --}}
@props(['prompt'])

@php
    $href = route(auth()->check() ? 'diary.create' : 'diary.try', ['prompt' => $prompt]);
@endphp

<a
    href="{{ $href }}"
    data-track="prompt_write_clicked"
    rel="nofollow"
    {{ $attributes->class(['text-primary-600 dark:text-primary-400 shrink-0 text-sm font-semibold whitespace-nowrap hover:underline']) }}
>
    Write about this<span class="sr-only">: {{ $prompt }}</span> &rarr;
</a>
