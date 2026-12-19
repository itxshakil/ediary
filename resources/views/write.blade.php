{{-- Write before signing up. The text stays in this browser (entry-form.js) until the writer has an account. --}}
@extends('layouts.app')
@section('title', 'Write a Diary Entry Online, No Account Needed')
@section('description', 'Write your diary online right now, without signing up. Your words stay on your device until you choose to save them to a free private account.')

@section('content')
    <div class="container mx-auto max-w-2xl px-4 py-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Write a diary entry</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                No account needed to start. What you write stays in this browser until you decide to save it.
            </p>
        </div>

        <x-card>
            {{-- The fields have no name, so submitting never puts the text in the sign-up URL. --}}
            <form method="GET" action="{{ route('register') }}" data-entry-form="guest">
                <input type="hidden" name="next" value="{{ route('diary.create', absolute: false) }}" />

                <x-writing-prompt class="mb-5" />

                <div class="mb-5">
                    <x-form.label for="title">
                        Title <span class="font-normal text-gray-500 dark:text-gray-400">(optional)</span></x-form.label>
                    <input
                        type="text"
                        id="title"
                        value="{{ $prompt }}"
                        maxlength="255"
                        placeholder="Give your entry a title…"
                        class="field"
                    />
                </div>

                <div class="mb-5">
                    <x-form.label for="entry">Entry</x-form.label>
                    <textarea
                        id="entry"
                        class="field notebook"
                        placeholder="Dear diary, today I…"
                        required
                        autofocus
                    ></textarea>
                    <x-dictate-button target="entry" class="mt-2" />
                </div>

                <noscript>
                    <p class="mb-3 text-sm text-red-600 dark:text-red-400">
                        This page needs JavaScript to keep your text. Please
                        <a href="{{ route('register') }}" class="underline">create an account</a> first.
                    </p>
                </noscript>

                <x-button size="lg" type="submit" class="w-full">Save my entry</x-button>
                <p class="mt-3 text-center text-sm text-gray-500 dark:text-gray-400">
                    Saving takes a free account: just an email, no name or phone number. Already have one?
                    <a href="{{ route('login') }}" class="text-primary-600 dark:text-primary-400 underline">Log in</a>
                    and your text will be waiting.
                </p>
            </form>
        </x-card>

        <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
            Not sure what to write? See some
            <a href="{{ url('blogs/diary-entry-examples') }}" class="text-primary-600 dark:text-primary-400 underline"
                >diary entry examples</a>
            or pick a
            <a href="{{ url('journal-prompts') }}" class="text-primary-600 dark:text-primary-400 underline"
                >journal prompt</a
            >.
        </p>
    </div>
@endsection
