<?php

declare(strict_types=1);

namespace App\Services\Diary;

use App\Diary;
use App\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Finds earlier entries worth meeting again today.
 */
final class LookBackService
{
    private const int LIMIT = 3;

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

        $today = CarbonImmutable::today($user->localTimezone());
        $years = $today->year - Carbon::parse($first)->setTimezone($user->localTimezone())->year;

        $found = collect();
        for ($ago = 1; $ago <= $years && $found->count() < self::LIMIT; $ago++) {
            $day = $today->subYearsNoOverflow($ago);
            // 29 February only has an anniversary in other leap years.
            if ($day->day === $today->day) {
                $found = $found->concat($this->entriesOn($user, $day, $ago === 1 ? 'One year ago' : "{$ago} years ago"));
            }
        }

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
     * @return Collection<int, array{label: string, entry: Diary}>
     */
    private function entriesOn(User $user, CarbonImmutable $day, string $label): Collection
    {
        return $user->diaries()
            ->where('created_at', '>=', $day->utc())
            ->where('created_at', '<', $day->addDay()->utc())
            ->oldest()
            ->limit(self::LIMIT)
            ->get()
            ->toBase()
            ->map(fn (Diary $entry): array => ['label' => $label, 'entry' => $entry]);
    }
}
