@extends('layouts.app')
@section('robots', 'noindex, nofollow')
@section('title', 'Passkeys')
@section('content')
    <div class="container mx-auto max-w-2xl px-4 py-6 sm:py-8" data-passkeys>
        <x-page-header
            title="Passkeys"
            subtitle="Log in with your face, fingerprint or screen lock. Your password keeps working."
        >
            <x-slot:actions>
                <x-button variant="ghost" href="{{ url('/settings') }}">Settings</x-button>
            </x-slot:actions>
        </x-page-header>

        @if ($passkeys->isNotEmpty())
            <ul class="mb-6 divide-y divide-gray-100 rounded-2xl border border-gray-200 bg-white dark:divide-gray-700/60 dark:border-gray-700 dark:bg-gray-800">
                @foreach ($passkeys as $passkey)
                    <li class="flex items-center gap-4 px-5 py-3" data-removable>
                        <x-icon name="key" class="size-5 text-gray-500 dark:text-gray-400" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ $passkey->name }}</p>
                            {{-- Reported by the passkey itself, so only shown when it is known. --}}
                            @if ($passkey->authenticator)
                                <p class="text-sm text-gray-600 dark:text-gray-300">
                                    Saved in {{ $passkey->authenticator }}
                                </p>
                            @endif
                            <p class="text-sm text-gray-600 dark:text-gray-300">
                                {{ $passkey->last_used_at ? 'Used ' . $passkey->last_used_at->diffForHumans(['options' => \Carbon\CarbonInterface::JUST_NOW]) : 'Not used yet' }}
                            </p>
                        </div>
                        <x-button
                            variant="ghost"
                            size="icon"
                            popovertarget="remove-passkey-{{ $passkey->id }}"
                            aria-label="Remove {{ $passkey->name }}"
                            ><x-icon name="trash"
                        /></x-button>
                        <div
                            id="remove-passkey-{{ $passkey->id }}"
                            popover
                            role="dialog"
                            aria-labelledby="remove-passkey-{{ $passkey->id }}-title"
                            class="confirm-dialog"
                        >
                            <h2 id="remove-passkey-{{ $passkey->id }}-title" class="text-lg font-semibold break-words">
                                Remove {{ $passkey->name }}?
                            </h2>
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                It can't log in to Ediary any more.
                            </p>
                            <form
                                method="POST"
                                action="{{ route('passkey.destroy', $passkey) }}"
                                data-remove="Passkey removed."
                                data-passkey-id="{{ $passkey->credential_id }}"
                                class="mt-6 flex justify-end gap-3"
                            >
                                @csrf
                                @method('DELETE')
                                <x-button
                                    variant="secondary"
                                    popovertarget="remove-passkey-{{ $passkey->id }}"
                                    popovertargetaction="hide"
                                    autofocus
                                >Keep it</x-button>
                                <x-button variant="danger" type="submit">Remove passkey</x-button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <form data-passkey-add hidden class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <x-form.label for="passkey-name">Name</x-form.label>
                <input
                    id="passkey-name"
                    name="name"
                    type="text"
                    required
                    maxlength="255"
                    autocomplete="off"
                    class="min-h-11 field"
                />
            </div>
            <x-button type="submit"><x-icon name="key" /> Add a passkey</x-button>
        </form>
        <p data-passkey-unsupported hidden class="text-gray-600 dark:text-gray-300">
            This browser can't add passkeys. Try your phone, or a newer browser.
        </p>
        <noscript><p>Adding a passkey needs JavaScript.</p></noscript>
    </div>
@endsection
