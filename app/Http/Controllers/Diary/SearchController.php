<?php

declare(strict_types=1);

namespace App\Http\Controllers\Diary;

use App\Diary;
use App\Enums\Mood;
use App\Enums\Privacy;
use App\Http\Controllers\Controller;
use App\Services\Diary\EntryTextSearch;
use App\User;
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
    public function __invoke(Request $request, EntryTextSearch $textSearch): Factory|View
    {
        $mood = Mood::tryFrom($this->value($request, 'mood'));
        $privacy = Privacy::tryFrom($this->value($request, 'privacy'));
        [$from, $to] = $this->dateRange($request, $request->user());

        $query = $request->user()->diaries()->getQuery()
            ->when($mood, fn (Builder $query) => $query->where('mood', $mood))
            ->when($privacy, fn (Builder $query) => $query->where('privacy', $privacy))
            ->writtenBetween($from, $to)
            ->when($request->boolean('has_title'), fn (Builder $query) => $query->whereNotNull('title'));

        $textSearch->filter($query, $this->value($request, 'q'));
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
     * First and last day of the chosen range, as days in the writer's timezone.
     *
     * @return array{CarbonImmutable|null, CarbonImmutable|null}
     */
    private function dateRange(Request $request, User $user): array
    {
        $today = $user->localDay();

        return match ($this->value($request, 'date_range')) {
            'today' => [$today, null],
            'week' => [$today->startOfWeek(), null],
            'month' => [$today->startOfMonth(), null],
            'year' => [$today->startOfYear(), null],
            'custom' => [
                $this->day($this->value($request, 'date_from'), $user),
                $this->day($this->value($request, 'date_to'), $user),
            ],
            default => [null, null],
        };
    }

    private function day(string $value, User $user): ?CarbonImmutable
    {
        return CarbonImmutable::canBeCreatedFromFormat($value, 'Y-m-d')
            ? $user->localDay($value)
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
