@extends('layouts.app')
@section('title', $mood->label() . ' entries')
@section('content')
    <div class="container mx-auto max-w-4xl px-4 py-6 sm:py-8">
        <x-page-header :title="$mood->emoji() . ' ' . $mood->label()">
            <x-slot:actions>
                <x-button variant="secondary" href="{{ url('/diaries') }}">All entries</x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="space-y-4">
            @forelse ($entries as $entry)
                <x-diary-card :entry="$entry" />
            @empty
                <x-empty-state :title="'No ' . mb_strtolower($mood->label()) . ' entries yet'">
                    <x-slot:action>
                        <x-button href="{{ route('diary.create') }}">Write an entry</x-button>
                    </x-slot:action>
                </x-empty-state>
            @endforelse
        </div>

        <x-diary-paginator :collection="$entries" />
    </div>
@endsection
