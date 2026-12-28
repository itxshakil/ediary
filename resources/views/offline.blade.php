{{-- Kept on the device by service-worker.js and shown to whoever opens the app without a connection,
     so nothing here may depend on who is signed in. Saving is done by entry-form.js. --}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content" />
    <meta name="text-scale" content="scale" />
    <meta name="robots" content="noindex" />
    @include('includes.theme')
    <title>You're offline | {{ config('app.name', 'Ediary') }}</title>
    <link rel="icon" href="/icons/favicon-32x32.png" />
    <link rel="manifest" href="/manifest.webmanifest" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="accent-primary-500 font-sans antialiased dark:bg-gray-900 dark:text-white" data-offline-page>
    <main class="container mx-auto max-w-2xl px-4 py-8">
        <x-page-header title="You're offline" subtitle="Write now. It's added when you're back.">
            <x-slot:actions>
                <x-button variant="secondary" data-offline-retry>Try again</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-waiting-entries />

        <x-entry-form kind="offline" />
    </main>
    <x-toasts />
</body>
</html>
