<?php

declare(strict_types=1);

namespace App\Services\Diary;

use App\Diary;
use App\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Finds earlier entries worth meeting again today.
 */
final class LookBackService
{
    private const int LIMIT = 3;

    /** Fewer entries than this leave nothing to sum up. */
    private const int ENOUGH_TO_SUM_UP = 3;

    private const int MOST_TO_SUM_UP = 60;

    /**
     * Entries from this date in past years, newest first. Writers without any yet get the same day
     * last month or last week instead. Days are the writer's own.
     *
     * @return Collection<int, array{label: string, entry: Diary}>
     */
    public function onThisDay(User $user): Collection
    {
        $first = $user->diaries()->min('created_at');
        if ($first === null) {
            return collect();
        }

        $today = $user->localDay();
        $years = $today->year - Carbon::parse($first)->setTimezone($user->localTimezone())->year;

        $found = $this->entriesInPastYears($user, $today, $years);

        if ($found->isEmpty()) {
            $month = $today->subMonthNoOverflow();
            $found = $month->day === $today->day ? $this->entriesOn($user, $month, 'One month ago') : $found;
        }

        if ($found->isEmpty()) {
            $found = $this->entriesOn($user, $today->subWeek(), 'One week ago');
        }

        return $found->take(self::LIMIT)->values();
    }

    /**
     * The last 30 days, newest first, for the summary the writer's own browser makes.
     *
     * @return Collection<int, array{date: string, title: string|null, entry: string}>
     */
    public function recent(User $user): Collection
    {
        return $this->lastThirtyDays($user)
            ->latest()
            ->limit(self::MOST_TO_SUM_UP)
            ->get()
            ->toBase()
            ->map(fn (Diary $diary): array => [
                'date' => $diary->writtenAt($user->localTimezone())->format('l j F'),
                'title' => $diary->title,
                'entry' => $diary->entry,
            ]);
    }

    public function hasEnoughToSumUp(User $user): bool
    {
        return $this->lastThirtyDays($user)->count() >= self::ENOUGH_TO_SUM_UP;
    }

    /**
     * @return HasMany<Diary, User>
     */
    private function lastThirtyDays(User $user): HasMany
    {
        return $user->diaries()->where('created_at', '>=', now()->subDays(30));
    }

    /**
     * One query for all years: a single entry about 1901 would otherwise cost one for each since.
     *
     * @return Collection<int, array{label: string, entry: Diary}>
     */
    private function entriesInPastYears(User $user, CarbonImmutable $today, int $years): Collection
    {
        // 29 February only has an anniversary in other leap years.
        $days = collect($years > 0 ? range(1, $years) : [])
            ->map(fn (int $ago): CarbonImmutable => $today->subYearsNoOverflow($ago))
            ->filter(fn (CarbonImmutable $day): bool => $day->day === $today->day);
        if ($days->isEmpty()) {
            return collect();
        }

        $yearsAgo = fn (Diary $entry): int => $today->year - $entry->writtenAt($user->localTimezone())->year;

        return $user->diaries()
            ->where(function (Builder $query) use ($days): void {
                foreach ($days as $day) {
                    $query->orWhere(fn (Builder $query) => $query->writtenBetween($day, $day));
                }
            })
            ->with('tags')
            ->oldest()
            ->get()
            ->toBase()
            ->sortBy($yearsAgo)
            ->map(fn (Diary $entry): array => ['label' => $yearsAgo($entry) === 1 ? 'One year ago' : "{$yearsAgo($entry)} years ago", 'entry' => $entry]);
    }

    /**
     * @return Collection<int, array{label: string, entry: Diary}>
     */
    private function entriesOn(User $user, CarbonImmutable $day, string $label): Collection
    {
        return $user->diaries()
            ->writtenBetween($day, $day)
            ->with('tags')
            ->oldest()
            ->limit(self::LIMIT)
            ->get()
            ->toBase()
            ->map(fn (Diary $entry): array => ['label' => $label, 'entry' => $entry]);
    }
}
