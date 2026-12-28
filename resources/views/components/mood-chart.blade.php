{{-- The last seven days: a square per day with a mood, joined only to its direct neighbours. --}}
@props(['moodData' => []])

@php
    // One column of 100 per day; a score from -2 to 2 sits between 20 and 140.
    $marks = collect($moodData)->map(fn (array $day, int $i): ?array => $day['score'] === null ? null : ['x' => $i * 100 + 50, 'y' => 80 - $day['score'] * 30]);
@endphp

@if ($marks->filter()->isNotEmpty())
    <figure {{ $attributes }}>
        <svg viewBox="0 0 700 160" class="w-full" aria-hidden="true">
            <line x1="0" x2="700" y1="80" y2="80" class="stroke-gray-200 dark:stroke-gray-700" stroke-width="1.5" />
            @foreach ($marks as $i => $mark)
                @if ($mark && ($next = $marks->get($i + 1)))
                    <line
                        x1="{{ $mark['x'] }}"
                        y1="{{ $mark['y'] }}"
                        x2="{{ $next['x'] }}"
                        y2="{{ $next['y'] }}"
                        class="stroke-primary-600 dark:stroke-primary-400"
                        stroke-width="3"
                    />
                @endif
            @endforeach
            @foreach ($marks->filter() as $i => $mark)
                <rect
                    data-mood-mark
                    x="{{ $mark['x'] - 8 }}"
                    y="{{ $mark['y'] - 8 }}"
                    width="16"
                    height="16"
                    class="fill-primary-600 dark:fill-primary-400"
                />
            @endforeach
        </svg>
        <ol class="grid grid-cols-7 text-center text-sm text-gray-600 dark:text-gray-300">
            @foreach ($moodData as $day)
                <li title="{{ $day['label'] ?? 'No mood' }}">
                    <span class="block h-7 text-xl leading-7" aria-hidden="true">{{ $day['emoji'] }}</span>
                    {{ $day['day'] }}<span class="sr-only">: {{ $day['label'] ?? 'no mood' }}</span>
                </li>
            @endforeach
        </ol>
    </figure>
@endif
