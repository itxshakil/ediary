@extends('layouts.app')
@section('title', 'Create a Free Private Diary')
@section('description', 'Create your free Ediary account with just an email. Private by default, encrypted at rest, unlimited entries, and works offline.')

@push('head')
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@type": "WebPage",
            "name": "Ediary Registration",
            "url": "https://ediary.shakiltech.com/register",
            "description": "Start journaling privately with Ediary. Create your free account today!",
            "breadcrumb": {
                "@type": "BreadcrumbList",
                "itemListElement": [
                    {
                        "@type": "ListItem",
                        "position": 1,
                        "name": "Home",
                        "item": "https://ediary.shakiltech.com/"
                    },
                    {
                        "@type": "ListItem",
                        "position": 2,
                        "name": "Register",
                        "item": "https://ediary.shakiltech.com/register"
                    }
                ]
            },
            "publisher": {
                "@type": "Organization",
                "name": "Ediary",
                "url": "https://ediary.shakiltech.com",
                "logo": {
                    "@type": "ImageObject",
                    "url": "https://ediary.shakiltech.com/icons/android-icon-192x192.png"
                },
                "sameAs": ["https://twitter.com/itxshakil", "https://www.linkedin.com/in/shakil-alam"]
            }
        }
    </script>
@endpush

@section('content')
    <x-auth-card title="Create your account" subtitle="Free and private. Just an email, no name or phone number.">
        <p
            data-draft-note
            hidden
            class="mb-5 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-200"
        >
            Your entry is safe on this device and will be waiting in your diary.
        </p>
        <form method="POST" action="{{ route('register') }}" class="space-y-5" data-busy-submit>
            @csrf
            <input type="hidden" name="timezone" data-timezone />
            <x-form.spam-trap />
            <x-form.email autofocus />
            <x-form.password autocomplete="new-password" />
            <x-button size="lg" type="submit" class="w-full">Create account</x-button>
        </form>
        <p class="mt-6 text-center text-gray-600 dark:text-gray-300">
            Already have an account?
            <a href="{{ route('login') }}" class="font-medium text-primary-600 hover:underline dark:text-primary-400"
                >Log in</a>
        </p>
    </x-auth-card>
@endsection
