<?php

declare(strict_types=1);

use NotificationChannels\WebPush\PushSubscription;

return [
    /*
     * The keys that identify this server to browsers' push services: `php artisan webpush:vapid` writes them
     * to .env. Create them once; new keys silence every device already signed up. Without them, reminders on
     * a device aren't offered at all.
     */
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', env('APP_URL')),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'pem_file' => env('VAPID_PEM_FILE'),
    ],

    'model' => PushSubscription::class,
    'table_name' => 'push_subscriptions',
    'database_connection' => null,
    'client_options' => ['timeout' => 10],
    'automatic_padding' => true,

    /*
     * Hosts of the push services browsers use. We send requests to the address a browser gives us, so
     * it has to be one of these or a subdomain of one.
     */
    'services' => [
        'fcm.googleapis.com',
        'push.services.mozilla.com',
        'push.apple.com',
        'notify.windows.com',
    ],
];
