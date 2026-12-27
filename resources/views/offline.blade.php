{{-- Kept on the device by service-worker.js and shown to whoever opens the app without a connection,
     so nothing here may depend on who is signed in. Saving is done by entry-form.js. --}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="text-scale" content="scale" />
    <meta name="robots" content="noindex" />
    <meta name="color-scheme" content="dark light" />
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)" />
    <meta name="theme-color" content="#101828" media="(prefers-color-scheme: dark)" />
    <title>You're offline | {{ config('app.name', 'Ediary') }}</title>
    <link rel="icon" href="/icons/old/icons-48.png" />
    <link rel="manifest" href="/manifest.webmanifest" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="accent-primary-500 font-sans antialiased dark:bg-gray-900 dark:text-white" data-offline-page>
    <main class="container mx-auto max-w-2xl px-4 py-8">
        <x-page-header title="You're offline" subtitle="Write now. Your entry is added when you're back online.">
            <x-slot:actions>
                <x-button variant="secondary" data-offline-retry>Try again</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-waiting-entries />

        <x-card>
            <form method="POST" action="{{ route('diary.store', absolute: false) }}" data-entry-form="offline">
                <div class="mb-5">
                    <x-form.label for="title">Title</x-form.label>
                    <input type="text" id="title" name="title" maxlength="255" placeholder="Optional" class="field" />
                </div>

                <div class="mb-5">
                    <x-form.label for="entry">Entry</x-form.label>
                    <textarea
                        id="entry"
                        name="entry"
                        class="field notebook"
                        placeholder="Dear diary, today I…"
                        required
                        autofocus
                    ></textarea>
                </div>

                <x-mood-picker class="mb-6" legend="Mood" />

                <x-button size="lg" type="submit" class="w-full">Save entry</x-button>
            </form>
        </x-card>
    </main>
    <x-toasts />
</body>
</html>
