<?php

declare(strict_types=1);

namespace App\Support;

use App\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Keeps a chosen backup between looking at it and confirming. It is someone's whole diary, so it is
 * encrypted like the entries themselves and gone within the hour.
 */
final class PendingImport
{
    private const string DIRECTORY = 'imports';

    private const int KEPT_FOR_MINUTES = 30;

    public function put(User $user, string $json): void
    {
        $this->disk()->put($this->path($user), Crypt::encryptString($json));
    }

    public function get(User $user): ?string
    {
        $path = $this->path($user);
        if (! $this->disk()->exists($path) || $this->isOld($path)) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $this->disk()->get($path));
        } catch (DecryptException) {
            // Cut short, or from before the key changed: as good as gone.
            return null;
        }
    }

    public function forget(User $user): void
    {
        $this->disk()->delete($this->path($user));
    }

    public function prune(): void
    {
        foreach ($this->disk()->files(self::DIRECTORY) as $path) {
            if ($this->isOld($path)) {
                $this->disk()->delete($path);
            }
        }
    }

    private function isOld(string $path): bool
    {
        return $this->disk()->lastModified($path) < now()->subMinutes(self::KEPT_FOR_MINUTES)->getTimestamp();
    }

    private function path(User $user): string
    {
        return self::DIRECTORY . '/' . $user->id;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
