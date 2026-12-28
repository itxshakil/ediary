@extends('layouts.app')
@section('title', 'Search people')

@section('robots', 'noindex, follow')

@section('description', 'Find people who share their diary entries on Ediary.')

@section('content')
    <div>
        <div class="container mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="mb-8">
                <h1 class="mb-4 text-3xl font-bold text-gray-900 dark:text-white">Find people</h1>

                <form action="{{ route('search') }}" method="GET" class="relative">
                    <div class="relative">
                        <svg class="absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            type="search"
                            aria-label="Name or username"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Name or username"
                            class="field pr-4 pl-12"
                            autofocus
                        />
                    </div>
                </form>

                @if (request('q'))
                    <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">
                        @if ($users->total() > 0)
                            Found
                            <span class="font-semibold text-gray-900 dark:text-white">{{ number_format($users->total()) }}</span>
                            {{ Str::plural('person', $users->total()) }} matching “{{ request('q') }}”
                        @endif
                    </p>
                @endif
            </div>

            <div class="space-y-4">
                @forelse ($users as $user)
                    <x-profile-search-caard :user="$user" />
                @empty
                    <x-empty-state title="Nobody found" body="Try another name or username.">
                        <x-slot:icon>
                            <x-icon name="people" />
                        </x-slot:icon>
                    </x-empty-state>
                @endforelse
            </div>

            @if ($users->hasPages())
                <div class="mt-8">{{ $users->withQueryString()->links() }}</div>
            @endif
        </div>
    </div>
@endsection
