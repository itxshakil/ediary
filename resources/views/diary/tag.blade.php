@extends('layouts.app')
@section('title', '#' . $tag . ' entries')
@section('content')
    <div class="container mx-auto max-w-4xl px-4 py-6 sm:py-8">
        <x-page-header :title="'#' . $tag">
            <x-slot:actions>
                <x-button variant="secondary" href="{{ url('/diaries') }}">All entries</x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="space-y-4">
            @forelse ($entries as $entry)
                <x-diary-card :entry="$entry" />
            @empty
                <x-empty-state :title="'No entries tagged #' . $tag" />
            @endforelse
        </div>

        <x-diary-paginator :collection="$entries" />
    </div>
@endsection
