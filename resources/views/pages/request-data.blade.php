@extends('layouts.app')

@section('title', 'Request/Download your data')

@section('content')
    <x-auth-card title="Download all my data" subtitle="Your profile and every entry, in one JSON file.">
        <form method="POST" action="{{ route('request.data') }}">
            @csrf
            <x-button size="lg" type="submit" class="w-full"><x-icon name="download" /> Download my data</x-button>
        </form>
    </x-auth-card>
@endsection
