<?php

declare(strict_types=1);

namespace App;

use App\Enums\Audience;
use App\Enums\Mood;
use App\Enums\Privacy;
use App\Support\Traits\HasTags;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Factories\DiaryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

/**
 * @property Carbon    $created_at
 * @property Privacy   $privacy
 * @property Mood|null $mood
 */
#[Fillable(['entry',
    'title',
    'mood',
    'privacy',
    'is_featured',
    'allow_comments',
])]
final class Diary extends Model
{
    /** @use HasFactory<DiaryFactory> */
    use HasFactory;
    use HasTags;

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * Whether $viewer (null for a guest) is allowed to see this entry.
     */
    public function isVisibleTo(?User $viewer): bool
    {
        if ($viewer instanceof User && $this->user_id === $viewer->id) {
            return true;
        }

        $audience = match (true) {
            ! $viewer instanceof User => Audience::Guests,
            $this->owner->profile->follower()->where('user_id', $viewer->id)->exists() => Audience::Followers,
            default => Audience::Guests,
        };

        return $this->privacy->allows($audience);
    }

    /**
     * When it was written, on the writer's own clock.
     */
    public function writtenAt(string $timezone): CarbonImmutable
    {
        return $this->created_at->toImmutable()->setTimezone($timezone);
    }

    protected function casts(): array
    {
        return [
            'mood' => Mood::class,
            'privacy' => Privacy::class,
            'is_featured' => 'boolean',
            'allow_comments' => 'boolean',
        ];
    }

    /**
     * @return Attribute<string, string>
     */
    protected function entry(): Attribute
    {
        // Cached so a card that reads the text several times decrypts it once.
        return Attribute::make(get: static fn (string $value) => Crypt::decryptString($value), set: fn (string $value): array => ['entry' => Crypt::encryptString($value)])->shouldCache();
    }

    /**
     * Entries anyone may read: the single rule for what is publicly visible.
     *
     * @param Builder<Diary> $query
     */
    #[Scope]
    protected function public(Builder $query): void
    {
        $query->where('privacy', Privacy::Public->value);
    }

    /**
     * Entries from $from to $to, both included and both days in the writer's timezone (User::localDay).
     *
     * @param Builder<Diary> $query
     */
    #[Scope]
    protected function writtenBetween(Builder $query, ?CarbonImmutable $from, ?CarbonImmutable $to): void
    {
        $query
            ->when($from, fn (Builder $query, CarbonImmutable $from) => $query->where('created_at', '>=', $from->startOfDay()->utc()))
            ->when($to, fn (Builder $query, CarbonImmutable $to) => $query->where('created_at', '<', $to->startOfDay()->addDay()->utc()));
    }

    /**
     * @param Builder<Diary> $query
     */
    #[Scope]
    protected function search(Builder $query, ?string $search = null): void
    {
        if ($search === null || mb_trim($search) === '') {
            return;
        }

        $query->where(function (Builder $query) use ($search): void {
            foreach (preg_split('/\s+/u', $search, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $keyword) {
                $query->where(fn (Builder $query) => $query
                    ->where('title', 'like', sprintf('%%%s%%', $keyword))
                    ->orWhereRelation('tags', 'name', 'like', sprintf('%%%s%%', $keyword)));
            }
        });

    }
}
