@extends('layouts.app')
@section('title', 'Ediary FAQ: Privacy, Offline Writing and Your Entries')

@section('description', 'Answers to common questions about Ediary: who can see your entries, how privacy works, printing your diary, and why signup needs only an email.')

@push('head')
    <script type="application/ld+json">
        {!!
            json_encode([
                '@@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'name' => 'Frequently Asked Questions | Ediary',
                'url' => url('/faq'),
                'mainEntity' => array_map(fn (array $faq): array => [
                    '@type' => 'Question',
                    'name' => $faq['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => mb_trim(html_entity_decode(strip_tags(Str::inlineMarkdown($faq['a'])))),
                    ],
                ], config('faq.questions')),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
        !!}
    </script>
@endpush

@section('content')
    <div class="bg-white dark:bg-gray-900">
        <!-- Hero Section -->
        <div class="border-b border-gray-100 bg-gray-50 dark:border-gray-700 dark:bg-gray-800">
            <div class="container mx-auto px-4 py-16 text-center">
                <h1 class="mb-4 text-4xl font-extrabold text-gray-900 md:text-5xl dark:text-white">
                    Frequently Asked Questions
                </h1>
                <p class="mx-auto max-w-2xl text-xl text-gray-600 dark:text-gray-400">
                    Everything you need to know about Ediary. Can't find the answer you're looking for?
                    <a href="/contact" class="text-primary-600 hover:underline dark:text-primary-400"
                        >Contact our support team</a
                    >.
                </p>
            </div>
        </div>

        <div class="container mx-auto max-w-3xl px-4 py-16">
            <x-faq-list :questions="config('faq.questions')" />

            @include('blogs._cta')
        </div>
    </div>
@endsection
