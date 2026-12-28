@extends('layouts.app')
@section('title', 'Your entries')
@section('content')
    <div class="container mx-auto max-w-4xl px-4 py-6 sm:py-8">
        <x-page-header title="Entries" />

        <x-waiting-entries />

        {{-- Nothing to search before the first entry. --}}
        @if ($entries->total() > 0)
            <x-search-component />
        @endif

        <div class="space-y-4">
            @forelse ($entries as $entry)
                <x-diary-card :entry="$entry" />
            @empty
                <x-empty-state title="No entries yet">
                    <x-slot:action>
                        <x-button href="{{ route('diary.create') }}">Write an entry</x-button>
                    </x-slot:action>
                </x-empty-state>
            @endforelse
        </div>

        <x-diary-paginator :collection="$entries" />
    </div>
@endsection
