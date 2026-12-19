<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\ConnectedApp;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Laravel\Passport\Passport;

/**
 * Anyone can register an app, so registrations nobody connected are cleared out after a month.
 */
#[Description('Delete app registrations older than a month that no writer has connected')]
#[Signature('apps:prune')]
final class PruneUnusedApps extends Command
{
    public function handle(): int
    {
        $deleted = Passport::client()->newQuery()
            ->where('created_at', '<', now()->subMonth())
            ->whereNotIn('id', ConnectedApp::query()->select('client_id'))
            ->delete();

        $this->info("Deleted {$deleted} unused app registrations.");

        return self::SUCCESS;
    }
}
