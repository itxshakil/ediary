<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\Mood;
use App\Enums\Privacy;
use App\Exceptions\UnreadableBackup;
use Carbon\CarbonImmutable;
use JsonException;
use Throwable;

/**
 * The entries in a file from "Export as JSON" (ExportDiariesAction). One damaged entry refuses the
 * whole file, so a restored diary is never quietly missing a day.
 *
 * @phpstan-type BackupEntry array{title: ?string, entry: string, mood: ?Mood, privacy: Privacy, tags: list<string>, written_at: CarbonImmutable}
 */
final readonly class DiaryBackup
{
    public const int MAX_ENTRIES = 10_000;

    private const int MAX_DEPTH = 8;

    private const int LONGEST_TITLE = 255;

    private const int LONGEST_TAG = 191;

    /** The entry form goes back to 1900, which can still be 1899 in UTC. */
    private const string EARLIEST = '1899-12-31';

    private const string LATEST = '2038-01-18';

    /**
     * @param list<BackupEntry> $entries
     */
    private function __construct(public array $entries) {}

    /**
     * @throws UnreadableBackup
     */
    public static function parse(string $json): self
    {
        try {
            $rows = json_decode($json, associative: true, depth: self::MAX_DEPTH, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw UnreadableBackup::notABackup();
        }

        if (! is_array($rows) || ! array_is_list($rows) || $rows === [] || ! is_array($rows[0]) || ! array_key_exists('entry', $rows[0])) {
            throw UnreadableBackup::notABackup();
        }

        if (count($rows) > self::MAX_ENTRIES) {
            throw UnreadableBackup::tooMany(self::MAX_ENTRIES);
        }

        $entries = [];
        foreach ($rows as $index => $row) {
            $entries[] = self::entry($row) ?? throw UnreadableBackup::brokenEntry($index + 1);
        }

        return new self($entries);
    }

    /**
     * @return BackupEntry|null null when any part of it is damaged
     */
    private static function entry(mixed $row): ?array
    {
        if (! is_array($row) || ! is_string($row['entry'] ?? null) || ! is_string($row['created_at'] ?? null)) {
            return null;
        }

        $title = $row['title'] ?? null;
        $mood = $row['mood'] ?? null;
        $privacy = Privacy::tryFrom(is_string($row['privacy'] ?? null) ? $row['privacy'] : '');
        $tags = self::tags($row['tags'] ?? []);
        $writtenAt = self::time($row['created_at']);

        $damaged = ($title !== null && (! is_string($title) || mb_strlen($title) > self::LONGEST_TITLE))
            || ($mood !== null && (! is_string($mood) || Mood::tryFrom($mood) === null))
            || ! $privacy instanceof Privacy
            || $tags === null
            || ! $writtenAt instanceof CarbonImmutable;

        return $damaged ? null : [
            'title' => $title,
            'entry' => $row['entry'],
            'mood' => $mood === null ? null : Mood::from($mood),
            'privacy' => $privacy,
            'tags' => $tags,
            'written_at' => $writtenAt,
        ];
    }

    /**
     * @return list<string>|null
     */
    private static function tags(mixed $tags): ?array
    {
        if (! is_array($tags) || ! array_all($tags, static fn (mixed $tag): bool => is_string($tag) && mb_strlen($tag) <= self::LONGEST_TAG)) {
            return null;
        }

        return TagList::parse(implode(',', $tags));
    }

    private static function time(string $time): ?CarbonImmutable
    {
        try {
            $at = CarbonImmutable::createFromFormat(DATE_ATOM, $time);
        } catch (Throwable) {
            return null;
        }

        return $at instanceof CarbonImmutable && $at->betweenIncluded(self::EARLIEST, self::LATEST) ? $at->utc() : null;
    }
}
