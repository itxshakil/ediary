<?php

declare(strict_types=1);

namespace App;

use App\Support\Timezone;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Override;

/**
 * @property Profile|null $profile
 * @property string       $email
 * @property string       $password
 * @property string       $username
 * @property string|null  $timezone
 * @property bool         $reminders_enabled
 * @property int|null     $reminder_hour
 * @property int          $weekly_goal
 */
#[Fillable([
    'username', 'email', 'password', 'timezone', 'reminders_enabled', 'reminder_hour', 'weekly_goal',
])]
#[Hidden([
    'password', 'remember_token',
])]
final class User extends Authenticatable implements MustVerifyEmail, OAuthenticatable, PasskeyUser
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use HasPushSubscriptions;
    use Notifiable;
    use PasskeyAuthenticatable;

    /** From early morning to late evening: a reminder is about a day that has properly begun. */
    public const array REMINDER_HOURS = [5, 23];

    /** Mirrors the column default, for a user created in this request. */
    private const int DEFAULT_REMINDER_HOUR = 20;

    protected $with = ['profile'];

    // Mirrors the column default, so a user created in this request has a goal too.
    protected $attributes = ['weekly_goal' => 3];

    /**
     * @return HasMany<Diary, $this>
     */
    public function diaries(): HasMany
    {
        return $this->hasMany(Diary::class);
    }

    /**
     * @return HasOne<Profile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class)->withCount('follower')->withDefault();
    }

    /**
     * @return BelongsToMany<Profile, $this, Pivot>
     */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(Profile::class)->wherePivotNotNull('accepted_at');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * @return HasMany<ConnectedApp, $this>
     */
    public function connectedApps(): HasMany
    {
        return $this->hasMany(ConnectedApp::class);
    }

    /**
     * The writer's own timezone: streak days and reminder times follow it. Accounts from before
     * it was recorded fall back to the audience default until their next sign-in records it.
     */
    public function localTimezone(): string
    {
        return Timezone::usable($this->timezone) ?? config('app.user_timezone');
    }

    /**
     * The hour on the writer's own clock when a reminder may come.
     */
    public function reminderHour(): int
    {
        return $this->reminder_hour ?? self::DEFAULT_REMINDER_HOUR;
    }

    /**
     * Follows the writer when they travel or move: reminders keep to their own clock.
     */
    public function followTimezone(mixed $fromBrowser): void
    {
        $timezone = Timezone::fromBrowser($fromBrowser);
        if ($timezone !== null) {
            $this->update(['timezone' => $timezone]);
        }
    }

    /**
     * What a password manager shows next to the passkey.
     */
    public function getPasskeyDisplayName(): string
    {
        return $this->profile->name ?? $this->username;
    }

    /**
     * The start of a Y-m-d day in the writer's timezone; today without one.
     */
    public function localDay(?string $date = null): CarbonImmutable
    {
        return $date === null
            ? CarbonImmutable::today($this->localTimezone())
            : CarbonImmutable::createFromFormat('!Y-m-d', $date, $this->localTimezone());
    }

    #[Override]
    protected static function booted(): void
    {
        self::created(static function (self $user): void {
            $user->profile()->create(['name' => $user->username]);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'unverified_warned_at' => 'datetime',
            'last_reminder_sent_at' => 'datetime',
            'reminders_enabled' => 'boolean',
            'weekly_goal' => 'integer',
        ];
    }

    /**
     * People search is public, so it only matches what profiles already show, never the email.
     *
     * @param Builder<User> $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $query->where('username', 'like', sprintf('%%%s%%', $term))
            ->orWhereRelation('profile', 'name', 'like', sprintf('%%%s%%', $term));
    }
}
