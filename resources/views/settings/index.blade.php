@extends('layouts.app')
@section('title', 'Settings')
@php
    $user = auth()->user();
    $zone = old('timezone', $user->localTimezone());
    // Keep a legacy alias someone already has (e.g. Asia/Calcutta) selectable.
    $zones = collect(DateTimeZone::listIdentifiers())->push($zone)->unique()->sort();
    $goal = fn (int $days): string => $days === 7 ? 'Every day' : $days . ' ' . Str::plural('day', $days) . ' a week';
    $remindAt = (int) old('reminder_hour', $user->reminderHour());
    $today = $user->localDay()->toDateString();
    $clock = fn (int $hour): string => now()->setTime($hour, 0)->format('g a');
    $group = 'divide-y divide-gray-100 overflow-hidden rounded-2xl border border-gray-200 bg-white dark:divide-gray-700/60 dark:border-gray-700 dark:bg-gray-800';
@endphp
@section('content')
    <div class="container mx-auto max-w-2xl px-4 py-6 sm:py-8">
        <x-page-header title="Settings" />

        <div class="space-y-8">
            <section aria-labelledby="account">
                <h2 id="account" class="mb-2 font-semibold">Account</h2>
                <div class="{{ $group }}">
                    <x-settings-row
                        icon="user"
                        title="Username"
                        :value="'@' . $user->username"
                        :open="$errors->has('username')"
                    >
                        <form
                            method="POST"
                            action="{{ url('/username') }}"
                            class="flex flex-col gap-3 sm:flex-row"
                            data-busy-submit
                        >
                            @csrf
                            @method('PUT')
                            <div class="flex-1">
                                <label for="username" class="sr-only">Username</label>
                                <input
                                    id="username"
                                    name="username"
                                    type="text"
                                    value="{{ old('username', $user->username) }}"
                                    required
                                    minlength="5"
                                    maxlength="25"
                                    pattern="[A-Za-z0-9_\-]+"
                                    title="5 to 25 letters, numbers, dashes or underscores"
                                    autocomplete="username"
                                    spellcheck="false"
                                    class="min-h-11 field"
                                    @error('username') aria-invalid="true" @enderror
                                />
                                <x-form.error name="username" />
                            </div>
                            <x-button type="submit" variant="secondary">Save username</x-button>
                        </form>
                    </x-settings-row>

                    <x-settings-row
                        icon="mail"
                        title="Email"
                        :value="$user->email"
                        :open="$errors->hasAny('email', 'password')"
                    >
                        <form method="POST" action="{{ route('settings.email') }}" class="space-y-4" data-busy-submit>
                            @csrf
                            @method('PUT')
                            <div>
                                <x-form.label for="email">New email</x-form.label>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    required
                                    autocomplete="email"
                                    class="min-h-11 field"
                                    @error('email') aria-invalid="true" @enderror
                                />
                                <x-form.error name="email" />
                            </div>
                            <div>
                                <x-form.label for="email-password">Your password</x-form.label>
                                <div class="relative">
                                    <input
                                        id="email-password"
                                        type="password"
                                        name="password"
                                        required
                                        autocomplete="current-password"
                                        class="min-h-11 field pr-12"
                                        @error('password') aria-invalid="true" @enderror
                                    />
                                    <x-form.password-toggle for="email-password" />
                                </div>
                                <x-form.error name="password" />
                            </div>
                            <x-button type="submit" variant="secondary">Change email</x-button>
                        </form>
                    </x-settings-row>

                    <a href="{{ route('passkeys') }}" class="settings-link">
                        <x-icon name="key" class="size-5 text-gray-500 dark:text-gray-400" />
                        <span class="font-medium">Passkeys</span>
                        @if (($passkeys = $user->passkeys()->count()) > 0)
                            <span class="ml-auto text-sm text-gray-600 dark:text-gray-300">{{ $passkeys }}</span>
                        @endif
                        <x-icon
                            name="arrow-right"
                            @class(['size-4 text-gray-500 dark:text-gray-400', 'ml-auto' => $passkeys === 0])
                        />
                    </a>

                    <a href="{{ url('/password/change') }}" class="settings-link">
                        <x-icon name="lock" class="size-5 text-gray-500 dark:text-gray-400" />
                        <span class="font-medium">Change password</span>
                        <x-icon name="arrow-right" class="ml-auto size-4 text-gray-500 dark:text-gray-400" />
                    </a>
                </div>
            </section>

            <section aria-labelledby="writing">
                <h2 id="writing" class="mb-2 font-semibold">Writing</h2>
                <div class="{{ $group }}">
                    <x-settings-row
                        id="weekly-goal"
                        icon="target"
                        title="Weekly goal"
                        :value="$goal($user->weekly_goal)"
                        :open="$errors->has('weekly_goal')"
                    >
                        <form
                            method="POST"
                            action="{{ route('settings.goal') }}"
                            class="flex flex-col gap-3 sm:flex-row"
                            data-busy-submit
                        >
                            @csrf
                            @method('PUT')
                            <div class="flex-1">
                                <label for="weekly_goal" class="sr-only">Days a week</label>
                                <select id="weekly_goal" name="weekly_goal" class="select-rich min-h-11 field">
                                    @foreach (range(1, 7) as $days)
                                        <option
                                            value="{{ $days }}"
                                            @selected((int) old('weekly_goal', $user->weekly_goal) === $days)
                                        >
                                            {{ $goal($days) }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-form.error name="weekly_goal" />
                            </div>
                            <x-button type="submit" variant="secondary">Save goal</x-button>
                        </form>
                    </x-settings-row>

                    <x-settings-row
                        icon="bell"
                        title="Reminders"
                        :value="$user->reminders_enabled || $user->pushSubscriptions()->exists() ? 'Around ' . $clock($user->reminderHour()) : 'Off'"
                        :open="$errors->hasAny('timezone', 'reminder_hour')"
                    >
                        <p class="mb-2 text-sm text-gray-600 dark:text-gray-300">
                            On days you haven't written, once at most.
                        </p>
                        @if (\App\Support\PushService::isSetUp())
                            {{-- push.js shows this where the browser can receive notifications. --}}
                            <label
                                data-push-row
                                data-push-key="{{ config('webpush.vapid.public_key') }}"
                                hidden
                                class="flex min-h-11 items-center gap-3"
                            >
                                <input type="checkbox" role="switch" class="switch" />
                                Notification on this device
                                <span role="status" class="text-sm text-gray-500 dark:text-gray-400"></span>
                            </label>
                        @endif
                        <form
                            method="POST"
                            action="{{ route('settings.reminders') }}"
                            class="space-y-4"
                            data-busy-submit
                        >
                            @csrf
                            @method('PUT')
                            <label class="flex min-h-11 items-center gap-3">
                                <input
                                    type="checkbox"
                                    name="reminders_enabled"
                                    value="1"
                                    @checked(old('reminders_enabled', $user->reminders_enabled))
                                    role="switch"
                                    class="switch"
                                />
                                Email, if no device gets a notification
                            </label>
                            <div>
                                <x-form.label for="reminder_hour">Remind me at</x-form.label>
                                <select id="reminder_hour" name="reminder_hour" class="select-rich min-h-11 field">
                                    @foreach (range(...\App\User::REMINDER_HOURS) as $hour)
                                        <option value="{{ $hour }}" @selected($remindAt === $hour)>
                                            {{ $clock($hour) }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-form.error name="reminder_hour" />
                            </div>
                            <div>
                                <x-form.label for="timezone">Timezone</x-form.label>
                                <select id="timezone" name="timezone" class="select-rich min-h-11 field">
                                    @foreach ($zones as $option)
                                        <option value="{{ $option }}" @selected($zone === $option)>
                                            {{ str_replace('_', ' ', $option) }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-form.error name="timezone" />
                            </div>
                            <x-button type="submit" variant="secondary">Save reminders</x-button>
                        </form>
                    </x-settings-row>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-3 px-5 py-3">
                        <span class="flex items-center gap-3.5">
                            <x-icon name="light" class="size-5 text-gray-500 dark:text-gray-400" />
                            <span class="font-medium">Appearance</span>
                        </span>
                        <x-theme-switch id="settings-theme" class="sm:ml-auto" />
                    </div>
                </div>
            </section>

            <section aria-labelledby="privacy">
                <h2 id="privacy" class="mb-2 font-semibold">Privacy</h2>
                <div class="{{ $group }}">
                    <x-settings-row icon="download" title="Export your entries">
                        <div class="flex flex-wrap gap-3">
                            <x-button
                                variant="secondary"
                                href="{{ route('diary.export', ['format' => 'csv']) }}"
                                data-save-as="ediary-{{ $today }}.csv"
                            >Export as CSV</x-button>
                            <x-button
                                variant="secondary"
                                href="{{ route('diary.export', ['format' => 'json']) }}"
                                data-save-as="ediary-{{ $today }}.json"
                            >Export as JSON</x-button>
                            <x-button
                                variant="ghost"
                                href="{{ url('/request-data') }}"
                                data-save-as="ediary-account-{{ $today }}.json"
                            >Download all my data</x-button>
                        </div>
                    </x-settings-row>
                    <x-settings-row icon="upload" title="Import entries" :open="$errors->has('backup')">
                        <form
                            method="POST"
                            action="{{ route('import.store') }}"
                            enctype="multipart/form-data"
                            class="space-y-4"
                            data-busy-submit
                        >
                            @csrf
                            <div>
                                <x-form.label for="backup">A file from "Export as JSON"</x-form.label>
                                <input
                                    id="backup"
                                    type="file"
                                    name="backup"
                                    accept=".json,application/json"
                                    required
                                    aria-describedby="backup-help"
                                    class="min-h-11 field file:mr-3 file:cursor-pointer file:rounded-full file:bg-gray-100 file:px-3 file:py-1 file:text-sm file:font-medium dark:file:bg-gray-700"
                                    @error('backup') aria-invalid="true" @enderror
                                />
                                <x-form.error name="backup" />
                                <p id="backup-help" class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                    You see what is in it before anything is added. Entries you already have are
                                    skipped, and one you edited since comes back as a second copy.
                                </p>
                            </div>
                            <x-button type="submit" variant="secondary">Check file</x-button>
                        </form>
                    </x-settings-row>
                    <a href="{{ url('/security') }}" class="settings-link">
                        <x-icon name="info" class="size-5 text-gray-500 dark:text-gray-400" />
                        <span class="font-medium">How your entries are protected</span>
                        <x-icon name="arrow-right" class="ml-auto size-4 text-gray-500 dark:text-gray-400" />
                    </a>
                    <a href="{{ route('account.delete') }}" class="settings-link text-red-600 dark:text-red-400">
                        <x-icon name="trash" class="size-5" />
                        <span class="font-medium">Delete my account</span>
                        <x-icon name="arrow-right" class="ml-auto size-4" />
                    </a>
                </div>
            </section>

            <section aria-labelledby="apps">
                <h2 id="apps" class="mb-2 font-semibold">Apps</h2>
                <div class="{{ $group }}">
                    {{-- pwa.js shows this where the browser can install and hides it once installed. --}}
                    <div data-install-row hidden class="flex min-h-15 items-center gap-3.5 px-5 py-2">
                        <x-icon name="phone" class="size-5 text-gray-500 dark:text-gray-400" />
                        <span class="font-medium">Install Ediary</span>
                        <x-button variant="secondary" class="ml-auto" data-install-action>Install</x-button>
                    </div>
                    @include('connected-apps.settings')
                </div>
            </section>
        </div>
    </div>
@endsection
