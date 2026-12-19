<?php

declare(strict_types=1);

namespace App\Http\Controllers\Diary;

use App\Diary;
use App\Enums\Mood;
use App\Enums\Privacy;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Search and filter the signed-in writer's own entries. Filters come from the URL, so values
 * that make no sense are ignored rather than rejected.
 */
final class SearchController extends Controller
{
    public function __invoke(Request $request): Factory|View
    {
        $mood = Mood::tryFrom($this->value($request, 'mood'));
        $privacy = Privacy::tryFrom($this->value($request, 'privacy'));
        [$from, $until] = $this->dateRange($request, $request->user()->localTimezone());

        $query = $request->user()->diaries()->getQuery()
            ->search($this->value($request, 'q'))
            ->when($mood, fn (Builder $query) => $query->where('mood', $mood))
            ->when($privacy, fn (Builder $query) => $query->where('privacy', $privacy))
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($until, fn (Builder $query) => $query->where('created_at', '<', $until))
            ->when($request->boolean('has_title'), fn (Builder $query) => $query->whereNotNull('title'));

        $this->sort($query, $this->value($request, 'sort'));

        return view('search.index', [
            'entries' => $query->with('tags')->paginate(6)->withQueryString(),
        ]);
    }

    private function value(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? $value : '';
    }

    /**
     * Start (inclusive) and end (exclusive) of the chosen range, as days in the writer's timezone.
     *
     * @return array{CarbonImmutable|null, CarbonImmutable|null}
     */
    private function dateRange(Request $request, string $timezone): array
    {
        $today = CarbonImmutable::today($timezone);

        [$from, $until] = match ($this->value($request, 'date_range')) {
            'today' => [$today, null],
            'week' => [$today->startOfWeek(), null],
            'month' => [$today->startOfMonth(), null],
            'year' => [$today->startOfYear(), null],
            'custom' => [
                $this->day($this->value($request, 'date_from'), $timezone),
                $this->day($this->value($request, 'date_to'), $timezone)?->addDay(),
            ],
            default => [null, null],
        };

        return [$from?->utc(), $until?->utc()];
    }

    private function day(string $value, string $timezone): ?CarbonImmutable
    {
        return CarbonImmutable::canBeCreatedFromFormat($value, 'Y-m-d')
            ? CarbonImmutable::createFromFormat('!Y-m-d', $value, $timezone)
            : null;
    }

    /**
     * @param Builder<Diary> $query
     */
    private function sort(Builder $query, string $sort): void
    {
        // Entries are encrypted, so their stored length stands in for how much was written.
        match ($sort) {
            'oldest' => $query->oldest(),
            'longest' => $query->orderByRaw('LENGTH(entry) DESC'),
            'shortest' => $query->orderByRaw('LENGTH(entry)'),
            default => $query->latest(),
        };
    }
}
