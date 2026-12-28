<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Mail\PasskeyAdded;
use App\User;
use Illuminate\Support\Facades\Mail;
use Laravel\Passkeys\Events\PasskeyRegistered;

/**
 * A passkey keeps working after the password changes, so its owner should always hear about a new one.
 */
final class SendPasskeyAddedNotification
{
    public function handle(PasskeyRegistered $event): void
    {
        /** @var User $user */
        $user = $event->user;
        $name = $event->passkey->name;

        // After the response: the passkey is already added, so a mail problem must not look like it failed.
        defer(fn () => Mail::to($user->email)->send(new PasskeyAdded($name)));
    }
}
