@extends('layouts.app')
@section('robots', 'noindex, nofollow')
@section('title', 'Thanks for contacting')
@section('content')
    <x-auth-card title="Message sent" subtitle="We'll reply by email.">
        <x-button size="lg" variant="secondary" href="{{ url('/') }}" class="w-full">Go home</x-button>
    </x-auth-card>
@endsection
