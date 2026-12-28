<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Comment;
use App\ConnectedApp;
use App\Diary;
use App\Like;
use App\Support\PendingImport;
use App\Tag;
use App\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;

/**
 * Removes a person and everything they wrote or did. What the database doesn't clear through its
 * own foreign keys is cleared here.
 */
final readonly class DeleteAccountAction
{
    public function __construct(private PendingImport $pendingImport) {}

    public function execute(User $user): void
    {
        $photo = $user->profile?->getRawOriginal('image');

        DB::transaction(function () use ($user): void {
            $this->removeReactions($user);
            $this->removeEntries($user);
            $this->removeConnectedApps($user);

            $user->pushSubscriptions()->delete();
            $user->profile?->followLinks()->detach();
            DB::table('profile_user')->where('user_id', $user->id)->delete();
            $user->profile()->delete();
            DB::table('password_resets')->where('email', $user->email)->delete();
            $user->delete();
        });

        $this->pendingImport->forget($user);

        // Last, because a file can't be brought back if the rest fails.
        if (is_string($photo) && $photo !== '') {
            Storage::disk('public')->delete($photo);
        }
    }

    /**
     * Other people's entries keep count of their likes and comments.
     */
    private function removeReactions(User $user): void
    {
        $entries = $user->likes()->pluck('diary_id')->merge($user->comments()->pluck('diary_id'))->unique();
        $user->likes()->delete();
        $user->comments()->delete();

        foreach ($entries as $id) {
            DB::table('diaries')->where('id', $id)->update([
                'likes_count' => Like::query()->where('diary_id', $id)->count(),
                'comments_count' => Comment::query()->where('diary_id', $id)->count(),
            ]);
        }
    }

    private function removeEntries(User $user): void
    {
        $taggings = fn () => DB::table('taggables')
            ->where('taggable_type', new Diary()->getMorphClass())
            ->whereIn('taggable_id', $user->diaries()->select('id'));

        /** @var Collection<int, int> $tags */
        $tags = $taggings()->distinct()->pluck('tag_id');
        $taggings()->delete();
        $user->diaries()->delete();

        // Tags are shared between people, but one only this person used is their own words.
        Tag::query()->whereIn('id', $tags)
            ->whereNotIn('id', DB::table('taggables')->select('tag_id'))
            ->delete();
    }

    private function removeConnectedApps(User $user): void
    {
        $user->connectedApps->each(fn (ConnectedApp $app) => $app->disconnect());

        $tokens = Passport::token()->newQuery()->where('user_id', $user->id);
        Passport::refreshToken()->newQuery()->whereIn('access_token_id', (clone $tokens)->select('id'))->delete();
        $tokens->delete();
        Passport::authCode()->newQuery()->where('user_id', $user->id)->delete();
    }
}
