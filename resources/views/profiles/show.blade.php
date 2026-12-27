@extends('layouts.app')
@section('robots', 'noindex, follow')

@section('title', $profile->name . ' on Ediary')

@push('head')
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@type": "ProfilePage",
            "mainEntity": {
                "@type": "Person",
                "name": "{{ $profile->name }}",
                "alternateName": "{{ $profile->user->username }}",
                "description": "{{ $profile->bio }}",
                "image": "{{ $profile->image }}",
                "interactionStatistic": [
                    {
                        "@type": "InteractionCounter",
                        "interactionType": "https://schema.org/FollowAction",
                        "userInteractionCount": "{{ $profile->follower_count }}"
                    },
                    {
                        "@type": "InteractionCounter",
                        "interactionType": "https://schema.org/WriteAction",
                        "userInteractionCount": "{{ $publicEntries->total() }}"
                    }
                ]
            }
        }
    </script>
@endpush

@section('description', mb_trim($profile->name . "'s profile on Ediary. " . $profile->bio))

@section('content')
    <div class="min-h-screen bg-linear-to-br from-gray-50/80 to-gray-100 dark:from-gray-900/80 dark:to-gray-800">
        <div class="container mx-auto px-4 py-8 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-4xl">
                <div class="shadow-card overflow-hidden rounded-2xl border border-gray-200/70 bg-white/90 dark:border-gray-700/60 dark:bg-gray-800/70">
                    {{-- Cover --}}
                    <div class="from-primary-500 h-32 bg-gradient-to-r via-purple-500 to-pink-500"></div>

                    <div class="p-6 sm:p-8">
                        <div class="flex flex-col gap-6 sm:flex-row">
                            {{-- Avatar --}}
                            <div class="-mt-16 flex-shrink-0 sm:-mt-20">
                                <div
                                    class="relative w-fit"
                                    @can('update', $profile) data-avatar-url="{{ url('/api/users/' . $profile->user->username . '/avatar') }}" @endcan
                                >
                                    <div class="avatar-skeleton h-32 w-32 rounded-full border-4 border-white shadow-xl sm:h-40 sm:w-40 dark:border-gray-800">
                                        <img
                                            src="{{ $profile->image }}"
                                            alt="Profile picture of {{ $profile->user->username }}"
                                            class="size-full object-cover"
                                        />
                                    </div>

                                    @can('update', $profile)
                                        <label class="press bg-primary-600 hover:bg-primary-700 has-focus-visible:outline-primary-500 absolute right-2 bottom-2 flex h-10 w-10 cursor-pointer items-center justify-center rounded-full shadow-lg has-focus-visible:outline-2 has-focus-visible:outline-offset-2">
                                            <span class="sr-only">Change profile picture</span>
                                            <svg aria-hidden="true" class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <input type="file" accept="image/*" class="sr-only" />
                                        </label>
                                        <p role="status" class="sr-only"></p>
                                    @endcan
                                </div>
                            </div>

                            {{-- Info --}}
                            <div class="min-w-0 flex-1" @can('update', $profile) data-profile @endcan>
                                {{-- View --}}
                                <div data-profile-view>
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-3">
                                                <h1
                                                    data-profile-name
                                                    class="truncate text-2xl font-semibold text-gray-900 sm:text-3xl dark:text-white"
                                                >
                                                    {{ $profile->name }}
                                                </h1>

                                                @can('update', $profile)
                                                    <x-button data-profile-edit-button> Edit Profile </x-button>
                                                @endcan
                                            </div>

                                            <p class="mt-1 text-gray-500 dark:text-gray-400">
                                                {{ '@'.$profile->user->username }}
                                            </p>

                                            {{-- Stats --}}
                                            <div class="mt-4 flex flex-wrap items-center gap-6 text-sm">
                                                <div class="flex items-center gap-2">
                                                    <span
                                                        data-follower-count
                                                        class="font-semibold text-gray-900 dark:text-white"
                                                    >
                                                        {{ number_format($profile->follower_count) }}
                                                    </span>
                                                    <span class="text-gray-500 dark:text-gray-400">{{ Str::plural('Follower', $profile->follower_count) }}</span>
                                                </div>

                                                <div class="flex items-center gap-2">
                                                    <span
                                                        id="followingView"
                                                        class="font-semibold text-gray-900 dark:text-white"
                                                    >
                                                        {{ number_format($profile->user->following_count) }}
                                                    </span>
                                                    <span class="text-gray-500 dark:text-gray-400">Following</span>
                                                </div>

                                                <div class="flex items-center gap-2">
                                                    <span class="font-semibold text-gray-900 dark:text-white">
                                                        {{ number_format($publicEntries->total()) }}
                                                    </span>
                                                    <span class="text-gray-500 dark:text-gray-400">{{ $isFollowing || Gate::allows('update', $profile) ? 'Shared entries' : 'Public entries' }}</span>
                                                </div>
                                            </div>

                                            <p
                                                data-profile-bio
                                                data-empty="No bio yet."
                                                class="mt-4 text-sm leading-relaxed text-gray-700 dark:text-gray-300"
                                            >
                                                {{ $profile->bio ?: 'No bio yet.' }}
                                            </p>
                                        </div>

                                        {{-- Actions --}}
                                        <div class="flex flex-col gap-2">
                                            @can('update', $profile)
                                            @else
                                                @auth
                                                    <div
                                                        data-follow-url="{{ route('follow.store', $profile->user) }}"
                                                        @if ($isFollowing) data-accepted @endif
                                                    >
                                                        <x-button data-follow :hidden="$isFollowing || $hasAsked"
                                                            >Follow</x-button>
                                                        <x-button
                                                            variant="secondary"
                                                            data-unfollow
                                                            :hidden="! $isFollowing && ! $hasAsked"
                                                        >
                                                            <span data-follow-label>{{ $isFollowing ? 'Following' : 'Requested' }}</span>
                                                            <span class="sr-only">Press to undo.</span>
                                                        </x-button>
                                                    </div>
                                                @else
                                                    <x-button href="{{ route('login', ['next' => route('profile.show', $profile->user, absolute: false)]) }}">Follow</x-button>
                                                @endauth
                                            @endcan
                                        </div>
                                    </div>
                                </div>

                                {{-- Edit --}}
                                @can('update', $profile)
                                    <form
                                        data-profile-edit
                                        method="POST"
                                        action="{{ url('/profile/' . $profile->user->username) }}"
                                        class="space-y-4"
                                        hidden
                                    >
                                        <div>
                                            <label for="profile-name" class="sr-only">Name</label>
                                            <input
                                                id="profile-name"
                                                data-profile-name-input
                                                type="text"
                                                placeholder="Name"
                                                value="{{ $profile->name }}"
                                                aria-describedby="profile-name-error"
                                                class="field"
                                            />
                                            <p
                                                id="profile-name-error"
                                                data-profile-name-error
                                                class="mt-1 text-xs text-red-600 dark:text-red-400"
                                                hidden
                                            ></p>
                                        </div>

                                        <div>
                                            <label for="profile-bio" class="sr-only">Bio</label>
                                            <textarea
                                                id="profile-bio"
                                                data-profile-bio-input
                                                rows="4"
                                                placeholder="A line or two about you"
                                                aria-describedby="profile-bio-error"
                                                class="field resize-none"
                                            >{{ $profile->bio }}</textarea>
                                            <p
                                                id="profile-bio-error"
                                                data-profile-bio-error
                                                class="mt-1 text-xs text-red-600 dark:text-red-400"
                                                hidden
                                            ></p>
                                        </div>

                                        <div class="flex gap-3">
                                            <x-button type="submit" data-profile-save>Save</x-button>
                                            <x-button variant="secondary" data-profile-cancel>Cancel</x-button>
                                        </div>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    </div>
                </div>

                @can('update', $profile)
                    @include('profiles._followers')
                @endcan

                {{-- Entries this viewer may read --}}
                <section class="mt-8" aria-labelledby="public-entries-heading">
                    <h2 id="public-entries-heading" class="mb-4 text-xl font-semibold text-gray-900 dark:text-white">
                        {{ $isFollowing ? 'Entries shared with you' : (Gate::allows('update', $profile) ? 'Shared entries' : 'Public entries') }}
                    </h2>

                    <div class="space-y-4">
                        @forelse ($publicEntries as $entry)
                            <x-diary-card :entry="$entry" :show-owner="true" />
                        @empty
                            <x-empty-state
                                title="No public entries yet"
                                body="Entries are private by default. Anything shared publicly will show up here."
                            />
                        @endforelse
                    </div>

                    <x-diary-paginator :collection="$publicEntries" />
                </section>

                @guest
                    @include('blogs._cta')
                @endguest
            </div>
        </div>
    </div>
@endsection
