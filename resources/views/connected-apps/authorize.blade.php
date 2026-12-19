{{-- Where someone decides whether an AI app may use their diary (Passport::authorizationView). --}}
@extends('layouts.app')
@section('title', 'Connect an app')
@section('content')
    <div class="container mx-auto max-w-xl px-4 py-8">
        <x-card>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Connect {{ $client->name }}?</h1>

            @if (! $user->hasVerifiedEmail())
                <p class="mt-3 text-gray-600 dark:text-gray-300">
                    Please verify your email address first. Then start again from the app.
                </p>
                <x-button href="{{ route('verification.notice') }}" class="mt-6">Verify my email</x-button>
            @else
                <p class="mt-3 text-gray-600 dark:text-gray-300">
                    It will be able to add private entries to the diary of
                    <strong class="break-words text-gray-900 dark:text-white">{{ $user->email }}</strong>. It can't
                    edit, delete or share anything.
                </p>
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                    The app chose its own name and we haven't checked it. After you connect, you go to
                    <strong class="break-words text-gray-900 dark:text-white">{{ $returnsTo }}</strong>. Only continue
                    if you started this yourself.
                </p>

                <form id="approve-app" method="POST" action="{{ route('connected-apps.approve') }}" class="mt-6">
                    @csrf
                    <input type="hidden" name="client_id" value="{{ $client->getKey() }}" />
                    <input type="hidden" name="auth_token" value="{{ $authToken }}" />
                    <label class="flex items-start gap-3 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                        <input
                            type="checkbox"
                            name="can_read"
                            value="1"
                            class="text-primary-600 focus:ring-primary-500/60 mt-1 size-4 shrink-0 rounded"
                        />
                        <span class="text-sm text-gray-600 dark:text-gray-300">
                            <span class="block font-medium text-gray-900 dark:text-white">Also let it read my diary</span>
                            Entries it reads are sent, readable, to the company behind the app, and its privacy policy
                            applies to them. Leave this off if you only want to add entries.
                        </span>
                    </label>
                </form>

                <div class="mt-6 flex flex-wrap gap-3">
                    <x-button type="submit" form="approve-app">Connect</x-button>
                    <form method="POST" action="{{ route('passport.authorizations.deny') }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="auth_token" value="{{ $authToken }}" />
                        <x-button type="submit" variant="ghost">Cancel</x-button>
                    </form>
                </div>
                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                    You can change this or disconnect the app in Settings at any time.
                </p>
            @endif
        </x-card>
    </div>
@endsection
