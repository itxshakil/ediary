@extends('layouts.app')
@section('title', 'Verify Your Email Address')

@section('description', 'Verify your email to activate your secure Ediary account. Your private, encrypted, and distraction-free space for your thoughts is one click away.')

@push('head')
    <script type="application/ld+json">
                {
                    "@@context": "https://schema.org",
            "@type": "WebPage",
            "name": "Email Verification - Ediary",
            "url": "{{ url('email/verify') }}",
            "description": "Verify your email to activate your secure and encrypted Ediary account.",
            "publisher": {
                "@type": "Organization",
                "name": "Ediary",
                "url": "https://ediary.shakiltech.com",
                "logo": {
                    "@type": "ImageObject",
                    "url": "https://ediary.shakiltech.com/icons/android-icon-192x192.png"
                }
            },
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
                        "name": "Email Verification",
                        "item": "{{ url('email/verify') }}"
                    }
                ]
            }
        }
    </script>
@endpush

@section('content')
    <x-auth-card title="Verify your email">
        <p>
            We sent a link to <strong class="break-words">{{ auth()->user()->email }}</strong>. Check your spam folder
            too.
        </p>
        @if (session('resent'))
            <p role="status" class="mt-4 flex items-center gap-2 text-green-700 dark:text-green-300">
                <x-icon name="check" /> We sent it again.
            </p>
        @endif
        <form method="POST" action="{{ route('verification.resend') }}" class="mt-6" data-busy-submit>
            @csrf
            <x-button size="lg" type="submit" class="w-full">Send the link again</x-button>
        </form>
        <details class="mt-6" @if ($errors->hasAny('email', 'password')) open @endif>
            <summary class="text-primary-600 dark:text-primary-400 flex min-h-11 cursor-pointer items-center font-medium">
                Wrong email address?
            </summary>
            <form method="POST" action="{{ route('verification.email') }}" class="mt-3 space-y-5" data-busy-submit>
                @csrf
                @method('PUT')
                <x-form.email label="Correct email" :value="auth()->user()->email" />
                <x-form.password label="Your password" />
                <x-button type="submit" variant="secondary" class="w-full">Correct email and resend</x-button>
            </form>
        </details>
        <a
            href="{{ url('/contact') }}"
            class="text-primary-600 dark:text-primary-400 mt-2 flex min-h-11 items-center font-medium hover:underline"
        >Contact support</a>
    </x-auth-card>
@endsection
