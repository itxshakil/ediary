{{-- Daily streak plus the weekly goal, which survives a missed day. $week comes from DiaryAnalyticsService::week(). --}}
@props(['streak' => 0, 'todayWritten' => false, 'week', 'goalReached' => false])

<section
    aria-label="Your writing week"
    @if ($goalReached) data-goal-reached @endif
    {{ $attributes->class(['flex flex-wrap items-center gap-x-6 gap-y-3']) }}
>
    <p class="flex items-center gap-2">
        <x-icon
            name="flame"
            @class(['size-8', 'text-orange-600 dark:text-orange-400' => $todayWritten, 'text-gray-400 dark:text-gray-500' => ! $todayWritten])
        />
        <span class="text-3xl font-bold tabular-nums" data-streak>{{ $streak }}</span>
        <span class="text-gray-600 dark:text-gray-300">{{ Str::plural('day', $streak) }} in a row</span>
    </p>

    <div class="flex items-center gap-3 sm:ml-auto">
        <ol class="goal-days flex gap-1.5">
            @foreach ($week['days'] as $day)
                <li @class([
                    'grid size-7 place-items-center rounded-full text-xs font-medium',
                    'bg-primary-600 text-white' => $day['written'],
                    'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400' => ! $day['written'],
                ])>
                    <span aria-hidden="true">{{ mb_substr($day['name'], 0, 1) }}</span>
                    <span class="sr-only">{{ $day['name'] }}: {{ $day['written'] ? 'written' : 'no entry' }}</span>
                </li>
            @endforeach
        </ol>
        <a
            href="{{ url('/settings') }}#weekly-goal"
            class="flex min-h-11 items-center text-sm text-gray-600 underline decoration-gray-300 underline-offset-4 hover:decoration-current dark:text-gray-300 dark:decoration-gray-600"
        >{{ $week['written'] >= $week['goal'] ? 'Weekly goal reached' : $week['written'] . ' of ' . $week['goal'] . ' ' . Str::plural('day', $week['goal']) }}</a>
    </div>
</section>
