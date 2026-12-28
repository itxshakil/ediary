@extends('layouts.app')

@section('title', 'Change your Password')

@section('content')
    <x-auth-card title="Change password">
        <form method="POST" action="{{ route('password.change') }}" class="space-y-5" data-busy-submit>
            @csrf
            <x-form.password id="current-password" name="current-password" label="Current password" autofocus />
            <x-form.password label="New password" autocomplete="new-password" />
            <x-form.password
                id="password_confirmation"
                name="password_confirmation"
                label="New password again"
                autocomplete="new-password"
            />
            <x-button size="lg" type="submit" class="w-full">Change password</x-button>
        </form>
    </x-auth-card>
@endsection
