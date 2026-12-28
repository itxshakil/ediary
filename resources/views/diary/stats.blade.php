@extends('layouts.app')
@section('title', 'Your writing stats')
@section('content')
    <div class="container mx-auto max-w-4xl px-4 py-6 sm:py-8">
        <x-page-header title="Stats" />

        @if ($stats['total_entries'] === 0)
            <x-empty-state title="Nothing to count yet">
                <x-slot:action>
                    <x-button href="{{ route('diary.create') }}">Write an entry</x-button>
                </x-slot:action>
            </x-empty-state>
        @else
            <x-dashboard :stats="$stats" :mood-data="$moodData" :can-look-back="$canLookBack" />
        @endif
    </div>
@endsection
