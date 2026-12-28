<?php

declare(strict_types=1);

namespace App\Support;

final class TagList
{
    /** What the tags table holds. */
    public const int LONGEST_TAG = 191;

    /**
     * Tag names from the comma-separated text the entry forms send, written one way ("Morning Run"
     * becomes "morning-run", as in tag-editor.js) so the same tag isn't stored twice.
     *
     * @return list<string>
     */
    public static function parse(mixed $rawTags): array
    {
        if (! is_string($rawTags)) {
            return [];
        }

        $names = array_map(
            static fn (string $tag): string => (string) preg_replace('/\s+/u', '-', mb_strtolower(mb_trim($tag))),
            explode(',', $rawTags),
        );

        return array_values(array_unique(array_filter($names, static fn (string $name): bool => $name !== '')));
    }
}
