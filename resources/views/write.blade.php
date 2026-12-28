{{-- Write before signing up. The text stays in this browser (entry-form.js) until the writer has an account. --}}
@extends('layouts.app')
@section('title', 'Write a Diary Entry Online, No Account Needed')
@section('description', 'Write your diary online right now, without signing up. Your words stay on your device until you choose to save them to a free private account.')

@section('content')
    <div class="container mx-auto max-w-3xl px-4 py-6 sm:py-8">
        <x-page-header title="Write a diary entry" subtitle="What you write stays in this browser until you save it." />

        <x-entry-form kind="guest" :prompt="$prompt" />

        <noscript>
            <p class="mt-4 text-red-600 dark:text-red-400">
                This page needs JavaScript to keep your text. Please
                <a href="{{ route('register') }}" class="underline">create an account</a> first.
            </p>
        </noscript>

        <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">
            Saving takes a free account. Already have one?
            <a
                href="{{ route('login', ['next' => route('diary.create', absolute: false)]) }}"
                class="text-primary-600 dark:text-primary-400 underline"
            >Log in</a>
        </p>

        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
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
