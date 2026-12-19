<?php

declare(strict_types=1);

namespace App\Listeners;

use App\ConnectedApp;
use App\Events\PasswordChanged;
use App\User;
use Illuminate\Auth\Events\PasswordReset;

/**
 * Someone changing their password may be locking another person out, so connected apps go too.
 */
final class DisconnectAppsAfterPasswordChange
{
    public function handle(PasswordChanged|PasswordReset $event): void
    {
        /** @var User $user */
        $user = $event->user;
        $user->connectedApps->each(fn (ConnectedApp $app) => $app->disconnect());
    }
}
