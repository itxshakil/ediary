<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\ReminderKind;
use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * The nudge on a device. Like the email it never includes entry text: lock screens are not private.
 */
final class WritingReminder extends Notification implements ShouldQueue
{
    use Queueable;

    private const int WORTH_SHOWING_FOR_SECONDS = 3 * 60 * 60;

    /**
     * @param string|null $againOn the writer's day (Y-m-d) of the reminder this one repeats
     */
    public function __construct(public ReminderKind $kind, public ?int $streak = null, public ?string $againOn = null) {}

    /**
     * Whether a reminder an hour from now would still be about today.
     */
    public static function canComeAgain(User $user): bool
    {
        return now($user->localTimezone())->addHour()->isSameDay($user->localDay());
    }

    /**
     * Asked when it leaves the queue: by then the day may be written about, or over.
     */
    public function shouldSend(User $user): bool
    {
        $today = $user->localDay();

        return ($this->againOn === null || $this->againOn === $today->toDateString())
            && $user->diaries()->writtenBetween($today, $today)->doesntExist();
    }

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

        $data = ['url' => route('diary.create', ['utm_source' => 'push', 'utm_campaign' => $this->kind->value], absolute: false)];

        $message = new WebPushMessage()
            ->title($this->kind->subject($this->streak))
            ->body($prompts[$now->dayOfYear % count($prompts)])
            ->icon('/icons/app/any-192.png')
            ->badge('/icons/app/monochrome-96.png')
            // A newer reminder replaces one that is still unread.
            ->tag('reminder')
            ->action('Write now', 'write')
            // A device that was off for hours, or past midnight, shouldn't be reminded of a day that is over.
            ->options(['TTL' => min(self::WORTH_SHOWING_FOR_SECONDS, (int) $now->diffInSeconds($now->copy()->endOfDay()))]);

        // Once is enough: the second reminder doesn't offer a third.
        if ($this->againOn === null && self::canComeAgain($user)) {
            // Signed, because the service worker may ask long after the session ended.
            $data['later'] = URL::temporarySignedRoute('reminders.later', $now->copy()->endOfDay(), array_filter([
                'user' => $user->id, 'kind' => $this->kind->value, 'streak' => $this->streak,
            ]));
            $message->action('Remind me later', 'later');
        }

        return $message->data($data);
    }
}
