@props(['stats', 'moodData', 'canLookBack' => false])

@php
    $periods = ['morning' => 'in the morning', 'afternoon' => 'in the afternoon', 'evening' => 'in the evening', 'night' => 'at night'];
    $usual = collect($stats['time_distribution'])->sortDesc()->keys()->first();
    $monday = auth()->user()->localDay()->startOfWeek();
    $today = auth()->user()->localDay();
@endphp

<div class="space-y-10">
    {{-- The year is the anchor of the page; the rest reads from it. --}}
    <section aria-labelledby="year">
        <h2 id="year" class="text-lg font-semibold">
            {{ trans_choice('{1} 1 entry|[2,*] :count entries', $stats['total_entries'], ['count' => number_format($stats['total_entries'])]) }} on {{ trans_choice('{1} 1 day|[2,*] :count days', $stats['active_days'], ['count' => number_format($stats['active_days'])]) }}
        </h2>
        <p class="mt-1 text-gray-600 dark:text-gray-300">
            {{ number_format($stats['total_words']) }} words. Your longest run is {{ $stats['longest_streak'] }} {{ Str::plural('day', $stats['longest_streak']) }},
            and you mostly write {{ $periods[$usual] }}.
        </p>

        <div class="heatmap mt-5" tabindex="0" role="img" aria-label="Days you wrote on in the past year">
            <div class="heatmap-grid">
                @for ($week = 51; $week >= 0; $week--)
                    @php($start = $monday->subWeeks($week))
                    {{-- The week a month starts in carries its name. --}}
                    <span class="overflow-visible text-xs whitespace-nowrap text-gray-500 dark:text-gray-400">{{ $start->addDays(6)->day <= 7 && $start->addDays(6)->startOfMonth()->lessThanOrEqualTo($today) ? $start->addDays(6)->format('M') : '' }}</span>
                    @for ($day = 0; $day < 7; $day++)
                        @php($date = $start->addDays($day))
                        @php($count = $stats['heatmap_data'][$date->toDateString()] ?? 0)
                        @if ($date->lessThanOrEqualTo($today))
                            <span
                                class="heatmap-day"
                                data-level="{{ min(3, $count) }}"
                                title="{{ $date->format('j M Y') }}: {{ $count === 0 ? 'no entries' : $count . ' ' . Str::plural('entry', $count) }}"
                            ></span>
                        @else
                            <span></span>
                        @endif
                    @endfor
                @endfor
            </div>
        </div>
    </section>

    @if ($moodData !== [])
        <section aria-labelledby="mood-week">
            <h2 id="mood-week" class="mb-3 text-lg font-semibold">Mood this week</h2>
            <x-mood-chart :mood-data="$moodData" class="max-w-2xl" />
        </section>
    @endif

    @if ($canLookBack)
        <x-look-back />
    @endif

    @if ($stats['mood_distribution'] !== [])
        <section aria-labelledby="moods">
            <h2 id="moods" class="mb-3 text-lg font-semibold">Moods</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($stats['mood_distribution'] as $value => $count)
                    @php($mood = \App\Enums\Mood::from($value))
                    <a href="{{ route('diary.mood', $mood) }}" class="chip">
                        <span aria-hidden="true">{{ $mood->emoji() }}</span>
                        {{ $mood->label() }}
                        <span class="text-gray-500 tabular-nums dark:text-gray-400">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($stats['top_tags'] !== [])
        <section aria-labelledby="tags">
            <h2 id="tags" class="mb-3 text-lg font-semibold">Tags</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($stats['top_tags'] as $tag => $count)
                    <a href="{{ route('diary.tag', $tag) }}" class="chip">
                        #{{ $tag }}
                        <span class="text-gray-500 tabular-nums dark:text-gray-400">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section aria-labelledby="milestones">
        <h2 id="milestones" class="mb-3 text-lg font-semibold">Milestones</h2>
        <ul class="grid grid-cols-2 gap-x-4 gap-y-5 sm:grid-cols-4">
            @foreach ($stats['achievements'] as $achievement)
                <li class="flex items-center gap-3">
                    <span
                        @class(['text-3xl', 'opacity-40 grayscale' => ! $achievement['unlocked']])
                        aria-hidden="true"
                    >{{ $achievement['icon'] }}</span>
                    <span @class(['text-sm', 'text-gray-500 dark:text-gray-400' => ! $achievement['unlocked'], 'font-medium' => $achievement['unlocked']])>
                        {{ $achievement['description'] }}
                        <span class="sr-only">{{ $achievement['unlocked'] ? '(reached)' : '(not yet)' }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </section>
</div>
