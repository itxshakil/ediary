@extends('layouts.app')
@section('title', 'Confirm your Password')
@section('content')
    <x-auth-card title="Confirm your password">
        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5" data-busy-submit>
            @csrf
            <x-form.password autofocus />
            <x-button size="lg" type="submit" class="w-full">Continue</x-button>
        </form>
        <a
            href="{{ route('password.request') }}"
            class="text-primary-600 dark:text-primary-400 mt-4 inline-flex min-h-11 items-center font-medium hover:underline"
        >Forgot password?</a>
    </x-auth-card>
@endsection
