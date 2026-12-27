<?php

declare(strict_types=1);

namespace App\Services\Diary;

use App\Diary;
use App\Tag;
use Illuminate\Database\Eloquent\Builder;

/**
 * Entry text is encrypted, so the database can't search it. This reads one writer's entries a batch at
 * a time and keeps those that contain every word, in the title, a tag or the text.
 */
final class EntryTextSearch
{
    private const int BATCH = 500;

    /**
     * Narrows a query over a single writer's entries. The order and other filters stay as they are.
     *
     * @param Builder<Diary> $entries
     */
    public function filter(Builder $entries, ?string $words): void
    {
        $words = preg_split('/\s+/u', mb_trim((string) $words), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        if ($words === []) {
            return;
        }

        $found = [];
        $candidates = (clone $entries)->reorder()->select(['id', 'title', 'entry'])->with('tags');
        foreach ($candidates->lazyById(self::BATCH) as $diary) {
            if ($this->containsAll($diary, $words)) {
                $found[] = $diary->id;
            }
        }

        $entries->whereKey($found);
    }

    /**
     * @param array<int, string> $words
     */
    private function containsAll(Diary $diary, array $words): bool
    {
        $text = implode("\n", [$diary->title, ...$diary->tags->map(fn (Tag $tag): string => $tag->name), $diary->entry]);

        return array_all($words, fn (string $word): bool => mb_stripos($text, $word) !== false);
    }
}
