{{-- Daily streak plus the weekly goal, which survives a missed day. $week comes from DiaryAnalyticsService::week(). --}}
@props(['streak' => 0, 'longestStreak' => 0, 'todayWritten' => false, 'week'])

@php
    $left = max(0, $week['goal'] - $week['written']);
@endphp

<div class="overflow-hidden rounded-xl bg-gradient-to-br from-orange-600 to-red-700 text-white shadow-lg">
    <div class="p-6">
        <div class="mb-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="text-5xl" aria-hidden="true">🔥</div>
                <div>
                    <div class="text-4xl font-bold">{{ $streak }}</div>
                    <div class="text-sm">Day Streak</div>
                </div>
            </div>

            <div class="text-right">
                <div class="text-2xl font-semibold">{{ $longestStreak }}</div>
                <div class="text-xs">Best Streak</div>
            </div>
        </div>

        <p class="mb-4 rounded-xl bg-black/15 p-3 text-sm font-medium">
            {{ $todayWritten ? "✨ Today's entry complete!" : 'A few lines today will keep it going.' }}
        </p>

        <div class="flex items-center justify-between text-xs">
            <span>This week</span>
            <span>{{ $week['written'] }} of {{ $week['goal'] }} {{ Str::plural('day', $week['goal']) }}</span>
        </div>
        <ol class="mt-2 flex gap-1">
            @foreach ($week['days'] as $day)
                <li class="flex-1 text-center text-xs">
                    <span @class(['mb-1 block h-2 rounded-full', 'bg-white' => $day['written'], 'bg-white/25' => ! $day['written']])></span>
                    <span aria-hidden="true">{{ mb_substr($day['name'], 0, 1) }}</span>
                    <span class="sr-only">{{ $day['name'] }}: {{ $day['written'] ? 'written' : 'no entry' }}</span>
                </li>
            @endforeach
        </ol>

        <div class="mt-4 border-t border-white/20 pt-4 text-center text-sm">
            <p>
                @if ($left > 0)
                    {{ $left }} more {{ Str::plural('day', $left) }} to reach your weekly goal. Any days count.
                @else
                    🎯 Weekly goal reached. Anything more is a bonus.
                @endif
            </p>
            @if ($week['streak'] > 1)
                <p class="mt-1 font-semibold">{{ $week['streak'] }} weeks in a row</p>
            @endif
            <a href="{{ url('/settings') }}#weekly-goal" class="mt-2 inline-block text-xs underline">Change goal</a>
        </div>
    </div>
</div>
