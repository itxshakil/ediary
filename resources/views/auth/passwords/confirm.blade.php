@extends('layouts.app')
@section('title', 'Confirm your Password')
@section('content')
    <x-auth-card title="Confirm your password">
        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5" data-busy-submit>
            @csrf
            <x-form.password autofocus />
            <x-button size="lg" type="submit" class="w-full">Continue</x-button>
        </form>
        @if (auth()->user()->hasPasskeysEnabled())
            <x-button size="lg" variant="secondary" class="mt-3 w-full" data-passkey-confirm hidden>
                <x-icon name="key" /> Use a passkey
            </x-button>
        @endif
        <a
            href="{{ route('password.request') }}"
            class="mt-4 inline-flex min-h-11 items-center font-medium text-primary-600 hover:underline dark:text-primary-400"
        >Forgot password?</a>
    </x-auth-card>
@endsection
