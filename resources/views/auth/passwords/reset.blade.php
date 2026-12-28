@extends('layouts.app')
@section('robots', 'noindex, nofollow')
@section('title', 'Reset Password')
@section('content')
    <x-auth-card title="Choose a new password">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-5" data-busy-submit>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}" />
            <x-form.email :value="request('email')" />
            <x-form.password label="New password" autocomplete="new-password" autofocus />
            <x-form.password
                id="password_confirmation"
                name="password_confirmation"
                label="New password again"
                autocomplete="new-password"
            />
            <x-button size="lg" type="submit" class="w-full">Save password</x-button>
        </form>
    </x-auth-card>
@endsection
