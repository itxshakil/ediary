@extends('layouts.app')
@section('robots', 'noindex, nofollow')
@section('title', 'Reset Password')
@section('content')
    <x-auth-card title="Reset your password" subtitle="We'll email you a link.">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-5" data-busy-submit>
            @csrf
            <x-form.email autofocus />
            <x-button size="lg" type="submit" class="w-full">Send the link</x-button>
        </form>
    </x-auth-card>
@endsection
