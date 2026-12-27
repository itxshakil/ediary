{{-- The writer's own view: who is asking to follow them, and who already does. --}}
@php
    $groups = array_filter([
        'Follow requests' => $followRequests,
        'Followers' => $profile->follower,
    ], fn ($people) => $people->isNotEmpty());
@endphp

@foreach ($groups as $heading => $people)
    <section class="mt-8" id="{{ Str::slug($heading) }}">
        <h2 class="mb-1 text-xl font-semibold text-gray-900 dark:text-white">{{ $heading }}</h2>
        @if ($loop->first)
            <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Followers can read your followers-only entries.</p>
        @endif
        <x-card>
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($people as $person)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <a href="{{ route('profile.show', $person) }}" class="flex min-w-0 items-center gap-3">
                            <img
                                src="{{ $person->profile->image }}"
                                alt=""
                                class="size-10 shrink-0 rounded-full object-cover"
                            />
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-gray-900 dark:text-white">{{ $person->profile->name }}</span>
                                <span class="block truncate text-sm text-gray-500 dark:text-gray-400">{{ '@' . $person->username }}</span>
                            </span>
                        </a>
                        <div class="flex gap-2">
                            @if ($person->pivot->accepted_at === null)
                                <form method="POST" action="{{ route('followers.accept', $person) }}">
                                    @csrf
                                    <x-button size="sm" type="submit" aria-label="Accept {{ $person->username }}"
                                        >Accept</x-button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('followers.destroy', $person) }}">
                                @csrf
                                @method('DELETE')
                                @php($action = $person->pivot->accepted_at === null ? 'Decline' : 'Remove')
                                <x-button
                                    size="sm"
                                    variant="ghost"
                                    type="submit"
                                    aria-label="{{ $action }} {{ $person->username }}"
                                >{{ $action }}</x-button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-card>
    </section>
@endforeach
