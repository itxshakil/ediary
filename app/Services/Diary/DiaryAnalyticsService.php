<?php

declare(strict_types=1);

namespace App\Services\Diary;

use App\Diary;
use App\Enums\Mood;
use App\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

final class DiaryAnalyticsService
{
    /**
     * Consecutive days with at least one entry, counted in the writer's own timezone. The current
     * streak stays alive until the end of today, so it only breaks once a whole day is missed.
     *
     * @return array{current:int,longest:int,todayWritten:bool}
     */
    public function streak(User $user): array
    {
        $timezone = $user->localTimezone();
        $days = $this->writtenDays($user);

        if ($days->isEmpty()) {
            return ['current' => 0, 'longest' => 0, 'todayWritten' => false];
        }

        $longest = 0;
        $run = 0;
        $previous = null;
        foreach ($days as $day) {
            $run = $previous !== null && Carbon::parse($previous)->addDay()->toDateString() === $day ? $run + 1 : 1;
            $longest = max($longest, $run);
            $previous = $day;
        }

        $today = now($timezone)->toDateString();
        $yesterday = now($timezone)->subDay()->toDateString();
        $current = in_array($days->last(), [$today, $yesterday], strict: true) ? $run : 0;

        return [
            'current' => $current,
            'longest' => $longest,
            'todayWritten' => $days->last() === $today,
        ];
    }

    /**
     * Progress towards the writer's own goal of days per week (Monday to Sunday, in their timezone),
     * and how many weeks in a row it was met. The current week only counts once its goal is met, so
     * an unfinished week never breaks the run.
     *
     * @return array{goal:int,written:int,streak:int,days:list<array{name:string,written:bool}>}
     */
    public function week(User $user): array
    {
        // At least one day, or every week in history would count as met.
        $goal = max(1, $user->weekly_goal);
        $monday = CarbonImmutable::now($user->localTimezone())->startOfWeek();
        $written = $this->writtenDays($user)->flip();
        $daysOf = fn (CarbonImmutable $week): array => array_map(fn (int $offset): array => [
            'name' => $week->addDays($offset)->format('l'),
            'written' => $written->has($week->addDays($offset)->toDateString()),
        ], range(0, 6));
        $count = fn (CarbonImmutable $week): int => count(array_filter(array_column($daysOf($week), 'written')));

        $streak = $count($monday) >= $goal ? 1 : 0;
        for ($week = $monday->subWeek(); $count($week) >= $goal; $week = $week->subWeek()) {
            $streak++;
        }

        return [
            'goal' => $goal,
            'written' => $count($monday),
            'streak' => $streak,
            'days' => $daysOf($monday),
        ];
    }

    /**
     * @param  EloquentCollection<int, Diary> $entries
     * @return array<string, mixed>
     */
    public function stats(User $user, EloquentCollection $entries): array
    {
        $timezone = $user->localTimezone();
        $today = $user->localDay();
        $totalEntries = $entries->count();
        $totalWords = $entries->sum(fn ($entry): int => str_word_count((string) $entry->entry));
        $streak = $this->streak($user);

        return [
            'total_entries' => $totalEntries,
            'entries_this_month' => $entries->where('created_at', '>=', $today->startOfMonth())->count(),
            'total_words' => $totalWords,
            'avg_words_per_entry' => $totalEntries > 0 ? (int) round($totalWords / $totalEntries) : 0,
            'active_days' => count($this->heatmapData($entries, $timezone)),
            'days_since_start' => $entries->isNotEmpty()
                ? (int) $entries->sortBy('created_at')->first()->writtenAt($timezone)->startOfDay()->diffInDays($today)
                : 0,
            'longest_entry' => $entries->max(fn ($entry): int => str_word_count((string) $entry->entry)),
            'mood_distribution' => $entries->whereNotNull('mood')
                ->groupBy('mood')
                ->map(fn (Collection $group): int => $group->count())
                ->sortDesc()
                ->toArray(),
            'time_distribution' => $this->timeDistribution($entries, $timezone),
            'heatmap_data' => $this->heatmapData($entries, $timezone),
            'top_tags' => $this->topTags($entries),
            'achievements' => $this->achievements($totalEntries, $totalWords, $streak),
        ];
    }

    /**
     * @return array<int, array{day:string,date:string,emoji:?string,label:?string,score:?int}>
     */
    public function moodData(User $user): array
    {
        $days = collect();
        $moodsByDate = $user->diaries()
            ->whereNotNull('mood')
            ->where('created_at', '>=', $user->localDay()->subDays(6)->utc())
            ->get()
            ->groupBy(fn ($entry): string => $entry->writtenAt($user->localTimezone())->toDateString());

        for ($i = 6; $i >= 0; $i--) {
            $date = $user->localDay()->subDays($i);
            $dateString = $date->toDateString();
            $entriesForDay = $moodsByDate->get($dateString, collect());

            if ($entriesForDay->isEmpty()) {
                $days->push([
                    'day' => $date->format('D'),
                    'date' => $dateString,
                    'emoji' => null,
                    'label' => null,
                    'score' => null,
                ]);

                continue;
            }

            /** @var Collection<int, Mood> $moods */
            $moods = $entriesForDay->map(fn ($entry): Mood => $entry->mood);
            $dominantMood = $moods->sortByDesc(fn (Mood $mood): int => $mood->score())->first();
            $averageScore = (int) round(Mood::averageScore($moods->all()));

            $days->push([
                'day' => $date->format('D'),
                'date' => $dateString,
                'emoji' => $dominantMood?->emoji(),
                'label' => $dominantMood?->label(),
                'score' => max(-2, min(2, $averageScore)),
            ]);
        }

        return $days->contains(fn (array $day): bool => $day['score'] !== null) ? $days->all() : [];
    }

    /**
     * Dates with at least one entry, oldest first, in the writer's own timezone.
     *
     * @return Collection<int, string>
     */
    private function writtenDays(User $user): Collection
    {
        // Read straight from the table: a model and two date objects per entry add up over the years.
        $stored = new DateTimeZone(config('app.timezone'));
        $timezone = new DateTimeZone($user->localTimezone());

        return $user->diaries()
            ->toBase()
            ->pluck('created_at')
            ->map(fn (string $at): string => new DateTimeImmutable($at, $stored)->setTimezone($timezone)->format('Y-m-d'))
            ->unique()
            ->sort()
            ->values();
    }

    /**
     * @param  EloquentCollection<int, Diary> $entries
     * @return array<string, int>
     */
    private function timeDistribution(EloquentCollection $entries, string $timezone): array
    {
        $hours = $entries->map(fn (Diary $entry): int => $entry->writtenAt($timezone)->hour);
        $between = fn (int $from, int $until): int => $hours->filter(fn (int $hour): bool => $hour >= $from && $hour < $until)->count();

        return [
            'morning' => $between(5, 12),
            'afternoon' => $between(12, 17),
            'evening' => $between(17, 21),
            'night' => $between(21, 24) + $between(0, 5),
        ];
    }

    /**
     * @param  EloquentCollection<int, Diary> $entries
     * @return array<string, int>
     */
    private function heatmapData(EloquentCollection $entries, string $timezone): array
    {
        $heatmap = [];

        foreach ($entries as $entry) {
            $date = $entry->writtenAt($timezone)->toDateString();
            $heatmap[$date] = ($heatmap[$date] ?? 0) + 1;
        }

        return $heatmap;
    }

    /**
     * @param  EloquentCollection<int, Diary> $entries
     * @return array<string, int>
     */
    private function topTags(EloquentCollection $entries): array
    {
        $tagCounts = [];

        foreach ($entries as $entry) {
            foreach ($entry->tags ?? [] as $tag) {
                $tagCounts[$tag->name] = ($tagCounts[$tag->name] ?? 0) + 1;
            }
        }

        arsort($tagCounts);

        return array_slice($tagCounts, 0, 10, preserve_keys: true);
    }

    /**
     * @param  array{current:int,longest:int,todayWritten:bool} $streak
     * @return array<int, array<string, bool|string>>
     */
    private function achievements(int $totalEntries, int $totalWords, array $streak): array
    {
        return [
            ['name' => 'First Entry', 'icon' => '🌱', 'description' => 'Write your first entry', 'unlocked' => $totalEntries >= 1],
            ['name' => 'Week Warrior', 'icon' => '💪', 'description' => '7-day streak', 'unlocked' => $streak['longest'] >= 7],
            ['name' => 'Monthly Master', 'icon' => '🎯', 'description' => '30-day streak', 'unlocked' => $streak['longest'] >= 30],
            ['name' => 'Century Club', 'icon' => '💯', 'description' => '100 entries', 'unlocked' => $totalEntries >= 100],
            ['name' => 'Word Wizard', 'icon' => '📚', 'description' => '10,000 words written', 'unlocked' => $totalWords >= 10000],
            ['name' => 'Year Legend', 'icon' => '👑', 'description' => '365-day streak', 'unlocked' => $streak['longest'] >= 365],
            ['name' => 'Prolific Writer', 'icon' => '✍️', 'description' => '500 entries', 'unlocked' => $totalEntries >= 500],
            ['name' => 'Novel Writer', 'icon' => '📖', 'description' => '50,000 words', 'unlocked' => $totalWords >= 50000],
        ];
    }
}
