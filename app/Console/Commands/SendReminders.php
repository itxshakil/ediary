<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ReminderKind;
use App\Mail\Reminder;
use App\Notifications\WritingReminder;
use App\Services\Diary\DiaryAnalyticsService;
use App\Support\PushService;
use App\Support\Timezone;
use App\User;
use Carbon\CarbonInterface;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Runs every half hour, because some timezones are half an hour off, and reminds the writers for whom it
 * is now the hour they chose, at most once a day, on their devices if they signed any up and by email otherwise:
 * a streak about to break, a first-entry nudge on days 1 and 3, or a win-back after 3 and 7 quiet days.
 */
#[Description('Send writing reminders to people for whom it is now the hour they chose')]
#[Signature('diary:send-reminders')]
final class SendReminders extends Command
{
    public function handle(DiaryAnalyticsService $analytics): int
    {
        $zonesByHour = collect(Timezone::identifiers())->groupBy(fn (string $zone): int => now($zone)->hour);

        $sent = 0;
        $push = PushService::isSetUp();
        User::query()
            ->where(function (Builder $query) use ($push): void {
                // Email only goes to confirmed addresses: a mistyped one belongs to someone else.
                $query->where(fn (Builder $query) => $query->where('reminders_enabled', operator: true)->whereNotNull('email_verified_at'));
                if ($push) {
                    $query->orWhereHas('pushSubscriptions');
                }
            })
            ->where(function (Builder $query) use ($zonesByHour): void {
                foreach ($zonesByHour as $hour => $zones) {
                    $query->orWhere(fn (Builder $query) => $query
                        ->where('reminder_hour', $hour)
                        ->where(fn (Builder $query) => $query
                            ->whereIn('timezone', $zones)
                            ->when($zones->contains(config('app.user_timezone')), fn (Builder $query) => $query->orWhereNull('timezone'))));
                }
            })
            ->withMax('diaries', 'created_at')
            ->withExists('pushSubscriptions')
            ->chunkById(200, function (Collection $users) use ($analytics, $push, &$sent): void {
                /** @var User $user */
                foreach ($users as $user) {
                    $kind = $this->reminderFor($user);
                    if (! $kind instanceof ReminderKind || $this->remindedToday($user)) {
                        continue;
                    }

                    $streak = $kind === ReminderKind::Streak ? $analytics->streak($user)['current'] : null;
                    if ($push && $user->getAttribute('push_subscriptions_exists')) {
                        $user->notify(new WritingReminder($kind, $streak));
                    } else {
                        Mail::to($user)->queue(new Reminder($user, $kind, $streak));
                    }

                    $user->forceFill(['last_reminder_sent_at' => now()])->save();
                    $sent++;
                }
            });

        $this->info(sprintf('Queued %d reminders.', $sent));

        return self::SUCCESS;
    }

    private function reminderFor(User $user): ?ReminderKind
    {
        $lastEntry = $user->getAttribute('diaries_max_created_at');

        if ($lastEntry === null) {
            return in_array($this->localDaysSince($user, $user->created_at ?? now()), [1, 3], strict: true) ? ReminderKind::FirstEntry : null;
        }

        return match ($this->localDaysSince($user, Carbon::parse($lastEntry, 'UTC'))) {
            1 => ReminderKind::Streak,
            3, 7 => ReminderKind::WinBack,
            default => null,
        };
    }

    private function remindedToday(User $user): bool
    {
        return $user->last_reminder_sent_at !== null && $this->localDaysSince($user, $user->last_reminder_sent_at) === 0;
    }

    /**
     * Whole calendar days between a moment and today, both in the writer's timezone.
     */
    private function localDaysSince(User $user, CarbonInterface|string $moment): int
    {
        $timezone = $user->localTimezone();

        return (int) Carbon::parse($moment, 'UTC')->setTimezone($timezone)->startOfDay()->diffInDays(now($timezone)->startOfDay());
    }
}
