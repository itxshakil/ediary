<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\UsernameChanged;
use App\Mail\UsernameChanged as MailUsernameChanged;
use Illuminate\Support\Facades\Mail;

final class SendUsernameChangedNotification
{
    /**
     * Handle the event.
     */
    public function handle(UsernameChanged $event): void
    {
        // After the response: the change is already made, so a mail problem must not look like it failed.
        defer(fn () => Mail::to($event->user->email)->send(new MailUsernameChanged($event->user)));
    }
}
