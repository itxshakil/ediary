@extends('layouts.app')
@section('title', 'Verify Your Email Address')

@section('description', 'Verify your email to activate your secure Ediary account. Your private, encrypted, and distraction-free space for your thoughts is one click away.')

@push('head')
    <script type="application/ld+json">
                {
                    "@@context": "https://schema.org",
            "@type": "WebPage",
            "name": "Email Verification – Ediary",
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
    <div class="from-primary-600/90 via-primary-700 flex min-h-screen items-center justify-center bg-gradient-to-br to-indigo-800 px-4 py-12">
        <div class="w-full max-w-5xl">
            <div class="flex flex-col overflow-hidden rounded-3xl bg-white shadow-2xl lg:flex-row dark:bg-gray-800">
                @include('auth.partials.left-branding')

                <div class="w-full p-8 sm:p-12 lg:w-1/2">
                    <div class="mb-8 text-center">
                        <h1 class="mb-2 text-3xl font-semibold text-gray-900 dark:text-white">Verify your email</h1>
                        <p class="text-sm text-balance text-gray-600 dark:text-gray-400">
                            Verify your email to unlock your secure and private journaling space.
                        </p>
                    </div>

                    <!-- Success Message -->
                    @if (session('resent'))
                        <div class="mb-6 rounded-xl bg-green-50 px-4 py-3 text-center text-sm text-green-700 dark:bg-green-900/20 dark:text-green-300">
                            A new verification link has been sent to your email.
                        </div>
                    @endif

                    <!-- Info Card -->
                    <div class="space-y-4 rounded-2xl border border-gray-200/70 bg-gray-50 p-6 dark:border-gray-700 dark:bg-gray-700/50">
                        <p class="text-sm leading-relaxed text-balance text-gray-700 dark:text-gray-300">
                            We sent a link to <strong class="break-words">{{ auth()->user()->email }}</strong>. Check
                            your spam folder too.
                        </p>

                        <p class="text-sm text-gray-700 dark:text-gray-300">Didn’t receive it?</p>

                        <form method="POST" action="{{ route('verification.resend') }}">
                            @csrf
                            <x-button size="lg" type="submit" class="w-full"> Resend verification email </x-button>
                        </form>
                    </div>

                    <details class="mt-6 text-sm" @if ($errors->hasAny('email', 'password')) open @endif>
                        <summary class="text-primary-600 dark:text-primary-400 cursor-pointer text-center font-medium">
                            Wrong email address?
                        </summary>
                        <form method="POST" action="{{ route('verification.email') }}" class="mt-4 space-y-4">
                            @csrf
                            @method('PUT')
                            <div>
                                <x-form.label for="email">Correct email</x-form.label>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email', auth()->user()->email) }}"
                                    required
                                    autocomplete="email"
                                    class="field"
                                    @error('email') aria-invalid="true" @enderror
                                />
                                <x-form.error name="email" />
                            </div>
                            <div>
                                <x-form.label for="password">Your password</x-form.label>
                                <div class="relative">
                                    <input
                                        id="password"
                                        type="password"
                                        name="password"
                                        required
                                        autocomplete="current-password"
                                        class="field pr-12"
                                        @error('password') aria-invalid="true" @enderror
                                    />
                                    <x-form.password-toggle for="password" />
                                </div>
                                <x-form.error name="password" />
                            </div>
                            <x-button type="submit" class="w-full">Correct email and resend</x-button>
                        </form>
                    </details>

                    <!-- Divider -->
                    <div class="relative my-10">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-gray-200 dark:border-gray-700"></div>
                        </div>
                        <div class="relative flex justify-center text-xs">
                            <span class="bg-white px-4 text-gray-400 dark:bg-gray-800"> Need help? </span>
                        </div>
                    </div>

                    <!-- Support -->
                    <div class="text-center">
                        <a
                            href="{{ url('/contact') }}"
                            class="text-primary-600 dark:text-primary-400 inline-flex items-center gap-1 text-sm hover:underline"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M8.228 9c.549-1.165 2.03-2 3.772-2
                                     2.21 0 4 1.343 4 3
                                     0 1.4-1.278 2.575-3.006 2.907
                                     -.542.104-.994.54-.994 1.093m0 3h.01
                                     M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                            Contact support
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
