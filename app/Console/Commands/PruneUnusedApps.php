<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\ConnectedApp;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Laravel\Passport\Passport;

/**
 * Anyone can register an app, so registrations are cleared out after a month without a connection.
 */
#[Description('Delete app registrations that no writer has had connected for a month')]
#[Signature('apps:prune')]
final class PruneUnusedApps extends Command
{
    public function handle(): int
    {
        $deleted = Passport::client()->newQuery()
            ->where('updated_at', '<', now()->subMonth())
            ->whereNotIn('id', ConnectedApp::query()->select('client_id'))
            ->delete();

        $this->info("Deleted {$deleted} unused app registrations.");

        return self::SUCCESS;
    }
}
