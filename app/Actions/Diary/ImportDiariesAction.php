<?php

declare(strict_types=1);

namespace App\Actions\Diary;

use App\Diary;
use App\Enums\Privacy;
use App\Support\DiaryBackup;
use App\Tag;
use App\User;
use Illuminate\Support\Facades\DB;

/**
 * Brings back the entries in a backup that aren't in the diary yet, all or none.
 *
 * @phpstan-import-type BackupEntry from DiaryBackup
 */
final class ImportDiariesAction
{
    private const int TAGS_PER_INSERT = 500;

    /**
     * @return list<BackupEntry>
     */
    public function missing(User $user, DiaryBackup $backup): array
    {
        $times = [];
        foreach ($backup->entries as $entry) {
            $times[$entry['written_at']->getTimestamp()] = true;
        }

        // The same words at the same second are the same entry. Only those have to be decrypted.
        $known = [];
        foreach ($user->diaries()->select(['id', 'entry', 'created_at'])->lazyById(500) as $diary) {
            $time = $diary->created_at->getTimestamp();
            if (isset($times[$time])) {
                $known[$this->key($time, $diary->entry)] = true;
            }
        }

        $missing = [];
        foreach ($backup->entries as $entry) {
            $key = $this->key($entry['written_at']->getTimestamp(), $entry['entry']);
            if (! isset($known[$key])) {
                $known[$key] = true;
                $missing[] = $entry;
            }
        }

        return $missing;
    }

    /**
     * @return int how many entries were added
     */
    public function execute(User $user, DiaryBackup $backup): int
    {
        return DB::transaction(function () use ($user, $backup): int {
            // A second tap on the button waits here, and then finds nothing missing.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $missing = $this->missing($user, $backup);
            $tags = [];
            foreach ($missing as $entry) {
                $id = $this->add($user, $entry);
                foreach ($entry['tags'] as $tag) {
                    $tags[$tag][] = $id;
                }
            }

            $this->tag($tags);

            return count($missing);
        });
    }

    /**
     * @param BackupEntry $entry
     */
    private function add(User $user, array $entry): int
    {
        $diary = $user->diaries()->make([
            'title' => $entry['title'],
            'entry' => $entry['entry'],
            'mood' => $entry['mood'],
            // Whatever it was before: restoring a diary must not publish anything.
            'privacy' => Privacy::Private,
        ]);
        $diary->forceFill(['created_at' => $entry['written_at']])->save();

        return $diary->id;
    }

    /**
     * Each tag is looked up once, however many entries have it.
     *
     * @param array<array-key, list<int>> $entriesByTag
     */
    private function tag(array $entriesByTag): void
    {
        $rows = [];
        foreach ($entriesByTag as $name => $entries) {
            // PHP turns a tag like "2026" into a number when it is a key.
            $tag = Tag::query()->firstOrCreate(['name' => (string) $name]);
            foreach ($entries as $entry) {
                $rows[] = ['tag_id' => $tag->id, 'taggable_id' => $entry, 'taggable_type' => new Diary()->getMorphClass()];
            }
        }

        foreach (array_chunk($rows, self::TAGS_PER_INSERT) as $chunk) {
            // Two spellings the database treats as one tag would otherwise collide.
            DB::table('taggables')->insertOrIgnore($chunk);
        }
    }

    private function key(int $time, string $entry): string
    {
        return $time . '|' . hash('sha256', $entry);
    }
}
