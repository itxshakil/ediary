<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Composer runs this at the end of every install (composer.json), and the server installs on every push.
 */
#[Description('Run new migrations and rebuild the caches after a deploy')]
#[Signature('app:deploy')]
final class Deploy extends Command
{
    public function handle(): int
    {
        // Without a .env Laravel calls itself production: that is CI or a fresh clone, not the server.
        if (! $this->laravel->isProduction() || ! is_file($this->laravel->environmentFilePath())) {
            $this->info('Not the server, so there is nothing to deploy.');

            return self::SUCCESS;
        }

        // The cache store stays: it holds the limits on wrong passwords and public forms.
        $this->step('optimize:clear', ['--except' => 'cache']);
        $this->step('migrate', ['--force' => true]);
        $this->step('optimize');

        return self::SUCCESS;
    }

    /**
     * Thrown rather than returned, so a failed deploy is reported by email like any other error.
     *
     * @param array<string, bool|string> $options
     */
    private function step(string $command, array $options = []): void
    {
        if ($this->call($command, $options) !== self::SUCCESS) {
            throw new RuntimeException("The deploy stopped: \"{$command}\" failed.");
        }
    }
}
