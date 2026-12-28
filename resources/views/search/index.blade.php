@extends('layouts.app')
@section('title', 'Search your entries')
@section('content')
    <div class="container mx-auto max-w-4xl px-4 py-6 sm:py-8">
        <x-page-header title="Entries" />

        <x-search-component />

        @if ($entries->isNotEmpty())
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-300" role="status">
                {{ trans_choice('{1} 1 entry found|[2,*] :count entries found', $entries->total(), ['count' => number_format($entries->total())]) }}
            </p>
        @endif

        <div class="space-y-4">
            @forelse ($entries as $entry)
                <x-diary-card :entry="$entry" />
            @empty
                <x-empty-state title="No entries found" body="Try another word or fewer filters.">
                    <x-slot:action>
                        <x-button variant="secondary" href="{{ url('/diaries') }}">Show all entries</x-button>
                    </x-slot:action>
                </x-empty-state>
            @endforelse
        </div>

        <x-diary-paginator :collection="$entries" />
    </div>
@endsection
