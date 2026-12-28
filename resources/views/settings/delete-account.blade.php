@extends('layouts.app')
@section('robots', 'noindex, nofollow')
@section('title', 'Delete your account')
@php
    $today = auth()->user()->localDay()->toDateString();
@endphp
@section('content')
    <div class="container mx-auto max-w-xl px-4 py-8">
        <x-page-header title="Delete your account" subtitle="Everything goes for good, on every device." />

        <div class="space-y-6">
            <x-card>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Keep a copy first</h2>
                <div class="mt-4 flex flex-wrap gap-3">
                    <x-button
                        variant="secondary"
                        href="{{ route('diary.export', ['format' => 'csv']) }}"
                        data-save-as="ediary-{{ $today }}.csv"
                    >Export as CSV</x-button>
                    <x-button
                        variant="secondary"
                        href="{{ route('diary.export', ['format' => 'json']) }}"
                        data-save-as="ediary-{{ $today }}.json"
                    >Export as JSON</x-button>
                </div>
            </x-card>

            <x-card>
                <form method="POST" action="{{ route('account.destroy') }}" data-busy-submit>
                    @csrf
                    @method('DELETE')
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">What is deleted</h2>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-gray-600 dark:text-gray-300">
                        <li>Your entries and their tags, likes and comments</li>
                        <li>Comments and likes you left for others</li>
                        <li>Your profile, photo and followers</li>
                        <li>Access for connected apps</li>
                    </ul>

                    <div class="mt-6">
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

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <x-button variant="secondary" size="lg" href="{{ url('/settings') }}">Cancel</x-button>
                        <x-button variant="danger" size="lg" type="submit">Delete my account</x-button>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
@endsection
