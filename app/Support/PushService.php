<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The services browsers receive notifications through.
 */
final class PushService
{
    /**
     * Whether this server has the keys it needs to send notifications.
     */
    public static function isSetUp(): bool
    {
        return filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key'));
    }

    /**
     * Whether an address belongs to one of them, so we never send a request anywhere else.
     */
    public static function owns(string $endpoint): bool
    {
        $url = parse_url($endpoint);
        if (! is_array($url) || ($url['scheme'] ?? '') !== 'https' || isset($url['port']) || isset($url['user'])) {
            return false;
        }

        $host = mb_strtolower($url['host'] ?? '');

        return array_any(config('webpush.services'), fn (string $service): bool => $host === $service || str_ends_with($host, '.' . $service));
    }
}
