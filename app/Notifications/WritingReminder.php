<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\ReminderKind;
use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * The nudge on a device. Like the email it never includes entry text: lock screens are not private.
 */
final class WritingReminder extends Notification implements ShouldQueue
{
    use Queueable;

    private const int WORTH_SHOWING_FOR_SECONDS = 3 * 60 * 60;

    public function __construct(public ReminderKind $kind, public ?int $streak = null) {}

    /**
     * @return array<int, class-string>
     */
    public function via(): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(User $user): WebPushMessage
    {
        $prompts = config('prompts.daily');
        $now = now($user->localTimezone());

        return new WebPushMessage()
            ->title($this->kind->subject($this->streak))
            ->body($prompts[$now->dayOfYear % count($prompts)])
            ->icon('/icons/app/any-192.png')
            ->badge('/icons/app/monochrome-96.png')
            // A newer reminder replaces one that is still unread.
            ->tag('reminder')
            ->data(['url' => route('diary.create', ['utm_source' => 'push', 'utm_campaign' => $this->kind->value], absolute: false)])
            // A device that was off for hours, or past midnight, shouldn't be reminded of a day that is over.
            ->options(['TTL' => min(self::WORTH_SHOWING_FOR_SECONDS, (int) $now->diffInSeconds($now->copy()->endOfDay()))]);
    }
}
