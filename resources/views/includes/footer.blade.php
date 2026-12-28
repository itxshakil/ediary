@php
    // Signed-in people have the app's own navigation, so theirs is only help.
    $links = auth()->check()
        ? ['/journal-prompts' => 'Prompts', '/faq' => 'Help', '/security' => 'Privacy', '/contact' => 'Contact']
        : [
            '/blog' => 'Blog',
            '/blogs/how-to-start-writing-a-diary' => 'How to write a diary',
            '/journal-prompts' => 'Journal prompts',
            '/private-diary' => 'Private diary',
            '/mood-journal' => 'Mood journal',
            '/voice-journal' => 'Voice journal',
            '/for-students' => 'For students',
            '/about' => 'About',
            '/faq' => 'Help',
            '/security' => 'Security and privacy',
            '/contact' => 'Contact',
        ];
@endphp

<footer class="mt-16 border-t border-gray-200 dark:border-gray-800">
    <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-8 text-sm text-gray-600 sm:px-6 lg:px-8 dark:text-gray-300">
        <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-4">
            <ul class="-mx-2 flex flex-wrap">
                @foreach ($links as $path => $label)
                    <li>
                        <a
                            href="{{ $path }}"
                            class="flex min-h-11 items-center px-2 hover:text-gray-900 hover:underline dark:hover:text-white"
                        >{{ $label }}</a>
                    </li>
                @endforeach
                <li>
                    <button
                        type="button"
                        data-share-app
                        class="flex min-h-11 cursor-pointer items-center gap-1.5 px-2 hover:text-gray-900 hover:underline dark:hover:text-white"
                    >
                        <x-icon name="share" class="size-4" /> Share Ediary
                    </button>
                </li>
            </ul>
            {{-- Signed in, it is in Settings. --}}
            @guest
                <x-theme-switch id="footer-theme" />
            @endguest
        </div>
        <p>
            &copy; {{ date('Y') }} Ediary, made by
            <a href="https://shakiltech.com" class="underline">Shakil Alam</a>
        </p>
    </div>
</footer>
