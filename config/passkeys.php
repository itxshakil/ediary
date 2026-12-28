<?php

declare(strict_types=1);

return [
    /*
     * The site passkeys belong to. They stop working if this host ever changes, so moving to another
     * domain means everyone adds theirs again.
     */
    'relying_party_id' => parse_url((string) config('app.url'), PHP_URL_HOST),
    'allowed_origins' => [mb_rtrim((string) config('app.url'), '/')],

    'user_handle_secret' => env('PASSKEYS_USER_HANDLE_SECRET', config('app.key')),
    'timeout' => 60000,
    'guard' => 'web',
    'middleware' => ['web'],

    // Adding or removing one takes the password (or another passkey) again.
    'management_middleware' => ['password.confirm'],

    // Counted per network in AppServiceProvider: every visit to the login page asks once, for autofill.
    'throttle' => 'throttle:passkeys',

    'redirect' => '/home',
];
