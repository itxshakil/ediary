@extends('layouts.app')
@section('title', 'Log in to Ediary')
@section('description', 'Log in to Ediary and keep writing your private thoughts. Private by default and encrypted at rest.')

@push('head')
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@type": "WebPage",
            "name": "Ediary Login",
            "url": "https://ediary.shakiltech.com/login",
            "description": "Log in to Ediary, a private, encrypted space to track your thoughts and goals.",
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
                        "name": "Login",
                        "item": "https://ediary.shakiltech.com/login"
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
    <x-auth-card title="Log in" data-passkey-area>
        <form method="POST" action="{{ route('login') }}" class="space-y-5" data-busy-submit>
            @csrf
            <input type="hidden" name="timezone" data-timezone />
            <div>
                <x-form.label for="login">Email or username</x-form.label>
                <input
                    id="login"
                    type="text"
                    name="login"
                    value="{{ old('login') }}"
                    required
                    autofocus
                    autocomplete="username webauthn"
                    autocapitalize="none"
                    spellcheck="false"
                    class="min-h-12 field"
                    @error('login') aria-invalid="true" @enderror
                />
                <x-form.error name="login" />
            </div>
            <x-form.password />
            <div class="flex items-center justify-between gap-4 text-sm">
                <label class="flex min-h-11 cursor-pointer items-center gap-2">
                    <input type="checkbox" name="remember" class="size-5 rounded" />
                    Stay logged in
                </label>
                <a
                    href="{{ route('password.request') }}"
                    class="flex min-h-11 items-center font-medium text-primary-600 hover:underline dark:text-primary-400"
                >Forgot password?</a>
            </div>
            <x-button size="lg" type="submit" class="w-full">Log in</x-button>
        </form>
        <x-button size="lg" variant="secondary" class="mt-3 w-full" data-passkey-login hidden>
            <x-icon name="key" /> Log in with a passkey
        </x-button>
        <p class="mt-6 text-center text-gray-600 dark:text-gray-300">
            New here?
            <a href="{{ route('register') }}" class="font-medium text-primary-600 hover:underline dark:text-primary-400"
                >Create an account</a>
        </p>
    </x-auth-card>
@endsection
