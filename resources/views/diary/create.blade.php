@extends('layouts.app')
@section('title', 'New entry')
@section('content')
    <div class="container mx-auto max-w-3xl px-4 py-6 sm:py-8">
        <x-page-header title="New entry" />
        <x-entry-form :prompt="$prompt" />
    </div>
@endsection
