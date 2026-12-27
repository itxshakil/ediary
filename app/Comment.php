<?php

declare(strict_types=1);

namespace App;

use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int   $user_id
 * @property Diary $diary
 */
#[Fillable([
    'diary_id',
    'user_id',
    'comment',
])]
final class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory;

    /**
     * People can take back what they said, and writers decide what stays under their entries.
     */
    public function canBeDeletedBy(?User $person): bool
    {
        return $person instanceof User && ($person->id === $this->user_id || $person->id === $this->diary->user_id);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function diary(): BelongsTo
    {
        return $this->belongsTo(Diary::class);
    }
}
