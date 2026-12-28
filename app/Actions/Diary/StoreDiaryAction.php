<?php

declare(strict_types=1);

namespace App\Actions\Diary;

use App\Diary;
use App\Enums\Privacy;
use App\Support\TagList;
use App\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Throwable;

final class StoreDiaryAction
{
    /**
     * @param array<string, mixed> $attributes
     *
     * @throws Throwable
     */
    public function execute(User $user, array $attributes): Diary
    {
        /** @var Diary $diary */
        $diary = DB::transaction(function () use ($user, $attributes): Diary {
            $writtenAt = $this->writtenAt($user, $attributes);
            $alreadySaved = Arr::get($attributes, 'created_at') === null ? null : $this->alreadySaved($user, $attributes['entry'], $writtenAt);
            if ($alreadySaved instanceof Diary) {
                return $alreadySaved;
            }

            /** @var Diary $diary */
            $diary = $user->diaries()->create([
                'title' => $attributes['title'] ?? null,
                'entry' => $attributes['entry'],
                'mood' => $attributes['mood'] ?? null,
                'privacy' => $attributes['privacy'] ?? Privacy::Private->value,
                'is_featured' => (bool) ($attributes['is_featured'] ?? false),
                'allow_comments' => (bool) ($attributes['allow_comments'] ?? true),
            ]);

            $tags = TagList::parse($attributes['tags'] ?? null);
            if ($tags !== []) {
                $diary->syncTags($tags);
            }

            if ($writtenAt instanceof CarbonImmutable) {
                $diary->forceFill(['created_at' => $writtenAt])->save();
            }

            return $diary->fresh(['tags']) ?? $diary;
        });

        return $diary;
    }

    /**
     * When it was written, if that isn't simply now: an offline entry brings its own time, and an entry
     * about an earlier day goes under that day, at the same time of day.
     *
     * @param array<string, mixed> $attributes
     */
    private function writtenAt(User $user, array $attributes): ?CarbonImmutable
    {
        $time = Arr::get($attributes, 'created_at');
        $day = Arr::get($attributes, 'written_on');
        if ($time === null && $day === null) {
            return null;
        }

        $at = ($time === null ? CarbonImmutable::now() : CarbonImmutable::parse($time))->utc()->startOfSecond();

        return $day === null
            ? $at
            : $user->localDay($day)->setTimeFrom($at->setTimezone($user->localTimezone()))->utc();
    }

    /**
     * An offline entry can arrive twice: from two tabs, or again when the page closed before the browser
     * heard it was saved.
     */
    private function alreadySaved(User $user, string $entry, ?CarbonImmutable $writtenAt): ?Diary
    {
        // Two copies arriving together wait for each other here.
        User::query()->whereKey($user->id)->lockForUpdate()->first();

        return $user->diaries()
            ->where('created_at', $writtenAt)
            ->with('tags')
            ->get()
            ->first(fn (Diary $diary): bool => $diary->entry === $entry);
    }
}
