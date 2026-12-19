@extends('layouts.app')
@section('title', 'Search your entries')
@section('content')
    <div class="container mx-auto max-w-7xl px-4 py-8">
        <x-search-component />

        <div class="space-y-4">
            @forelse ($entries as $entry)
                <x-diary-card :entry="$entry" />
            @empty
                <x-empty-state
                    title="No entries found"
                    body="Nothing matches this search. Try a different keyword or fewer filters, or write something new."
                >
                    <x-slot:action>
                        <div class="flex flex-col items-center justify-center gap-3 sm:flex-row">
                            <x-button href="{{ route('diary.create') }}">Write new entry</x-button>
                            <x-button variant="secondary" href="{{ route('home') }}">Clear search</x-button>
                        </div>
                    </x-slot:action>
                </x-empty-state>
            @endforelse
        </div>

        <x-diary-paginator :collection="$entries" />
    </div>
@endsection
