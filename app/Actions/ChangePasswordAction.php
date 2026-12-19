<?php

declare(strict_types=1);

namespace App\Actions;

use App\ConnectedApp;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The one way to set a new password. It may be locking someone else out, so every connected app
 * goes with it; other browsers are signed out because sessions are tied to the password (bootstrap/app.php).
 */
final class ChangePasswordAction
{
    public function execute(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            $user->connectedApps->each(fn (ConnectedApp $app) => $app->disconnect());
        });
    }
}
