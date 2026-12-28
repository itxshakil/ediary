@extends('layouts.app')
@section('title', 'Ediary: Private Online Diary That Works Offline')
@section('description', 'Ediary is a free, private online diary that works offline. Unlimited entries, encrypted at rest, private by default, and just an email to sign up.')
@push('head')
    <script type="application/ld+json">
        {!!
            json_encode([
                '@@context' => 'https://schema.org',
                '@graph' => [
                    [
                        // WebSite name/alternateName feed the site name Google shows above results.
                        '@type' => 'WebSite',
                        '@id' => url('/') . '#website',
                        'name' => 'Ediary',
                        'alternateName' => ['E-diary', 'Ediary App'],
                        'url' => url('/'),
                    ],
                    [
                        '@type' => 'WebApplication',
                        'name' => 'Ediary',
                        'url' => url('/'),
                        'description' => 'A free, private online diary that works offline. Unlimited entries, encrypted at rest and private by default.',
                        'applicationCategory' => 'LifestyleApplication',
                        'operatingSystem' => 'Any',
                        'browserRequirements' => 'Requires a modern web browser. Installable as an app.',
                        'isAccessibleForFree' => true,
                        'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'USD'],
                        'image' => url('/icons/android-icon-192x192.png'),
                        'screenshot' => [
                            url('/images/app/journal.webp'),
                            url('/images/app/stats.webp'),
                        ],
                        'author' => ['@type' => 'Person', 'name' => 'Shakil Alam', 'url' => 'https://github.com/itxshakil'],
                        'isPartOf' => ['@id' => url('/') . '#website'],
                    ],
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
        !!}
    </script>
@endpush

@section('content')
    <div class="bg-primary-700 text-white">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-12 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:px-8 lg:py-20">
            <div>
                <h1 class="text-4xl leading-tight font-bold sm:text-5xl lg:text-6xl">
                    A private online diary that works offline
                </h1>
                <p class="mt-5 text-lg text-primary-100 sm:text-xl">
                    Unlimited entries, encrypted at rest and private by default. Free, with nothing but an email.
                </p>
                <a
                    href="{{ route('diary.try') }}"
                    data-track="try_writing_clicked"
                    class="mt-6 inline-flex min-h-11 items-center gap-2 font-semibold underline underline-offset-4"
                >
                    <x-icon name="edit" /> Write something first, no account needed
                </a>
            </div>

            <div class="rounded-2xl bg-white p-6 text-gray-900 sm:p-8 dark:bg-gray-800 dark:text-gray-100">
                <h2 class="text-2xl font-semibold">Create your account</h2>
                <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5" data-busy-submit>
                    @csrf
                    <input type="hidden" name="timezone" data-timezone />
                    <x-form.spam-trap />
                    <x-form.email />
                    <x-form.password autocomplete="new-password" />
                    <div class="magnetic" data-magnetic>
                        <x-button size="lg" type="submit" class="w-full">Create account</x-button>
                    </div>
                </form>
                <p class="mt-5 text-center text-gray-600 dark:text-gray-300">
                    Already have an account?
                    <a href="{{ route('login') }}" class="font-medium text-primary-600 underline dark:text-primary-400"
                        >Log in</a>
                </p>
            </div>
        </div>
    </div>

    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 md:py-24 lg:px-8">
        <h2 class="text-3xl font-bold">What you get</h2>
        <div class="mt-10 grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
            <div class="reveal">
                <x-icon name="lock" class="size-8 text-primary-600 dark:text-primary-400" />
                <h3 class="mt-3 text-xl font-semibold">Private</h3>
                <p class="mt-2 text-gray-600 dark:text-gray-300">
                    Entries are encrypted at rest with AES-256, and only you can read them unless you share one.
                </p>
            </div>
            <div class="reveal">
                <x-icon name="cloud" class="size-8 text-primary-600 dark:text-primary-400" />
                <h3 class="mt-3 text-xl font-semibold">Offline</h3>
                <p class="mt-2 text-gray-600 dark:text-gray-300">
                    Write without a connection. Your entries sync when you are back online.
                </p>
            </div>
            <div class="reveal">
                <x-icon name="phone" class="size-8 text-primary-600 dark:text-primary-400" />
                <h3 class="mt-3 text-xl font-semibold">On your home screen</h3>
                <p class="mt-2 text-gray-600 dark:text-gray-300">
                    Install it on your phone or computer and it opens like any other app.
                </p>
            </div>
            <div class="reveal">
                <x-icon name="download" class="size-8 text-primary-600 dark:text-primary-400" />
                <h3 class="mt-3 text-xl font-semibold">Yours to keep</h3>
                <p class="mt-2 text-gray-600 dark:text-gray-300">
                    Export everything whenever you like. No ads, no data selling, and the code is open source.
                </p>
            </div>
        </div>
    </section>

    <section class="bg-gray-50 dark:bg-gray-800/50">
        <div class="mx-auto max-w-5xl px-4 py-16 sm:px-6 md:py-24 lg:px-8">
            <h2 class="text-3xl font-bold">See it on your phone</h2>
            <ul class="phone-shots mt-10">
                @foreach (['journal' => 'Your journal', 'write' => 'Writing an entry', 'stats' => 'Your year'] as $shot => $label)
                    <li>
                        <img
                            src="/images/app/{{ $shot }}.webp"
                            alt="{{ $label }} in Ediary"
                            width="780"
                            height="1688"
                            loading="lazy"
                            decoding="async"
                            class="dark:hidden"
                        />
                        <img
                            src="/images/app/{{ $shot }}-dark.webp"
                            alt="{{ $label }} in Ediary"
                            width="780"
                            height="1688"
                            loading="lazy"
                            decoding="async"
                            class="hidden dark:block"
                        />
                        <p class="mt-3 text-center font-medium">{{ $label }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="mx-auto max-w-3xl px-4 py-16 sm:px-6 md:py-24 lg:px-8">
        <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-3xl font-bold">Questions</h2>
            <x-button variant="secondary" href="{{ url('/faq') }}">All questions</x-button>
        </div>
        <x-faq-list
            :questions="array_filter(config('faq.questions'), fn (array $faq): bool => $faq['home'] ?? false)"
            heading="h3"
        />
    </section>

    <section class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 md:pb-24 lg:px-8">
        <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-3xl font-bold">From the blog</h2>
            <x-button variant="secondary" href="{{ url('/blog') }}">All articles</x-button>
        </div>
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach (collect(config('blog.posts'))->filter(fn (array $post): bool => $post['listed'] ?? true)->take(3) as $slug => $post)
                @include('blogs._card', ['slug' => $slug, 'post' => $post, 'heading' => 'h3'])
            @endforeach
        </div>
    </section>
@endsection
