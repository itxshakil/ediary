<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

final class ClientNetwork
{
    /**
     * What rate limits count by. An IPv6 connection gets a whole /64 and can use any address in it,
     * so all of those are one network; an IPv4 address stands for itself.
     */
    public static function of(Request $request): string
    {
        $address = (string) $request->ip();
        $bytes = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false ? false : inet_pton($address);

        return $bytes === false ? $address : bin2hex(mb_substr($bytes, 0, 8, '8bit'));
    }
}
