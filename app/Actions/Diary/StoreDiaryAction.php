<?php

declare(strict_types=1);

namespace App\Actions\Diary;

use App\Diary;
use App\Enums\Privacy;
use App\Support\TagList;
use App\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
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
            $alreadySaved = $this->alreadySaved($user, $attributes);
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

            $createdAt = Arr::get($attributes, 'created_at');
            if ($createdAt !== null) {
                $diary->forceFill(['created_at' => $createdAt])->save();
            }

            return $diary->fresh(['tags']) ?? $diary;
        });

        return $diary;
    }

    /**
     * An entry written offline carries its own time and can arrive twice: from two tabs, or again when
     * the page closed before the browser heard it was saved.
     *
     * @param array<string, mixed> $attributes
     */
    private function alreadySaved(User $user, array $attributes): ?Diary
    {
        $createdAt = Arr::get($attributes, 'created_at');
        if ($createdAt === null) {
            return null;
        }

        // Two copies arriving together wait for each other here.
        User::query()->whereKey($user->id)->lockForUpdate()->first();

        return $user->diaries()
            ->where('created_at', Carbon::parse($createdAt)->utc()->startOfSecond())
            ->with('tags')
            ->get()
            ->first(fn (Diary $diary): bool => $diary->entry === $attributes['entry']);
    }
}
