<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mail\UnverifiedAccount;
use App\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Mail;

/**
 * Writes once to people who signed up long ago, never confirmed their email and never used the account.
 * It only warns: nothing is deleted. Unverified people can write and comment, so any sign of use counts.
 */
#[Description('Ask people with an old, unverified and unused account whether they want to keep it')]
#[Signature('accounts:warn-unverified')]
final class WarnUnverifiedAccounts extends Command
{
    private const int AFTER_MONTHS = 11;

    public function handle(): int
    {
        $warned = 0;
        User::query()
            ->whereNull('email_verified_at')
            ->whereNull('unverified_warned_at')
            ->where('created_at', '<', now()->subMonths(self::AFTER_MONTHS))
            ->whereDoesntHave('diaries')
            ->whereDoesntHave('comments')
            ->whereDoesntHave('likes')
            ->whereDoesntHave('bookmarks')
            ->whereDoesntHave('connectedApps')
            ->whereDoesntHave('passkeys')
            // Requests nobody answered count too, in both directions.
            ->whereNotExists(fn (Builder $query) => $query->from('profile_user')->whereColumn('profile_user.user_id', 'users.id'))
            ->whereNotExists(fn (Builder $query) => $query->from('profile_user')
                ->join('profiles', 'profiles.id', '=', 'profile_user.profile_id')
                ->whereColumn('profiles.user_id', 'users.id'))
            ->chunkById(200, function (Collection $users) use (&$warned): void {
                /** @var User $user */
                foreach ($users as $user) {
                    Mail::to($user)->queue(new UnverifiedAccount($user));
                    $user->forceFill(['unverified_warned_at' => now()])->save();
                    $warned++;
                }
            });

        $this->info("Warned {$warned} people.");

        return self::SUCCESS;
    }
}
