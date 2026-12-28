<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Where to go back to, from an address anyone could have changed. Only the pages named here are
 * accepted, so it can't send people to another site or to an action.
 */
final class ReturnPath
{
    /** Pages that send guests to log in or sign up. */
    private const string AFTER_SIGN_IN = '#^/(diaries/create(\?[^\\\\]*)?|diary/public/\d+|user/[\w-]+)$#D';

    /** The writer's own lists of entries. */
    private const string AFTER_EDITING = '#^/(home|diaries|diary/search|diary/(tag|mood)/[^/\\\\?]+)(\?[^\\\\]*)?$#D';

    public static function afterSignIn(mixed $path): ?string
    {
        return self::allowed($path, self::AFTER_SIGN_IN);
    }

    public static function afterEditing(mixed $path): string
    {
        return self::allowed($path, self::AFTER_EDITING) ?? route('home', absolute: false);
    }

    /**
     * The path and query of one of our own addresses, such as the previous page's.
     */
    public static function fromUrl(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);

        return $path . (is_string($query) ? '?' . $query : '');
    }

    private static function allowed(mixed $path, string $pattern): ?string
    {
        return is_string($path) && ! str_contains($path, '..') && preg_match($pattern, $path) === 1 ? $path : null;
    }
}
