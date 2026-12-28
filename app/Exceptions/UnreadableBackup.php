<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A file that can't be imported. The message is shown to the person who chose it.
 */
final class UnreadableBackup extends RuntimeException
{
    public static function notABackup(): self
    {
        return new self("This isn't an Ediary export. Choose the file you got from \"Export as JSON\".");
    }

    public static function brokenEntry(int $number): self
    {
        return new self("Entry {$number} in this file is damaged, so nothing was imported.");
    }

    public static function tooMany(int $limit): self
    {
        return new self('This file has more than ' . number_format($limit) . ' entries, which is too many to import at once.');
    }
}
