@extends('layouts.app')
{{-- Entries are shared by link, not published: keep them out of search results. --}}
@section('robots', 'noindex, nofollow')
@section('title', $entry->title ?? 'Shared entry')
@section('content')
    <div class="entry-page container mx-auto max-w-3xl px-4 py-8">
        <x-diary-card :entry="$entry" :show-owner="true" />

        <div class="mt-4 flex items-center gap-4">
            @auth
                @php($liked = $entry->likes->contains('user_id', auth()->id()))
                <x-button
                    variant="secondary"
                    size="sm"
                    data-like-url="{{ route('diary.like', $entry) }}"
                    aria-pressed="{{ $liked ? 'true' : 'false' }}"
                    aria-label="Like this entry"
                >
                    <x-like-heart />
                    <span data-like-count>{{ $entry->likes_count }}</span>
                </x-button>
            @else
                <span class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    <x-like-heart />
                    <span>{{ $entry->likes_count }}</span>
                </span>
            @endauth
            <span class="text-sm text-gray-500 dark:text-gray-400">{{ $entry->views_count }} {{ Str::plural('view', $entry->views_count) }}</span>
            <x-button variant="secondary" size="sm" id="share-entry-btn" class="ml-auto"> Share </x-button>
        </div>

        <div class="mt-8">
            <div class="mb-4 flex min-h-11 items-center justify-between gap-4">
                <h2 class="text-lg font-semibold">
                    Comments (<span data-comment-count>{{ $entry->comments_count }}</span>)
                </h2>
                @php($people = $entry->comments->pluck('user')->unique('id'))
                @if ($people->count() > 1)
                    <ul class="avatar-fan" aria-label="People who commented">
                        @foreach ($people->take(5) as $person)
                            <li>
                                <a href="{{ route('profile.show', $person) }}" title="{{ $person->profile->name }}">
                                    <img src="{{ $person->profile->image }}" alt="{{ $person->username }}" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @auth
                @if ($entry->allow_comments)
                    <form method="POST" action="{{ route('diary.comment', $entry) }}" class="mb-6">
                        @csrf
                        <textarea
                            name="comment"
                            rows="3"
                            required
                            maxlength="2000"
                            placeholder="Write a comment..."
                            class="field"
                        >{{ old('comment') }}</textarea>
                        @error('comment')
                            <p class="mt-1 text-xs text-red-500 italic">{{ $message }}</p>
                        @enderror
                        <x-button size="sm" type="submit" class="mt-2"> Post comment </x-button>
                    </form>
                @else
                    <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">Comments are disabled for this entry.</p>
                @endif
            @else
                @php($next = ['next' => route('diary.public', $entry, absolute: false)])
                <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
                    <a href="{{ route('login', $next) }}" class="text-primary-600 hover:underline dark:text-primary-400"
                        >Log in</a>
                    or
                    <a
                        href="{{ route('register', $next) }}"
                        class="text-primary-600 hover:underline dark:text-primary-400"
                    >create a free diary</a>
                    to comment.
                </p>
            @endauth

            <div class="space-y-4">
                @forelse ($entry->comments as $comment)
                    <div class="flex gap-3" data-removable>
                        <img
                            src="{{ $comment->user->profile->image }}"
                            alt="{{ $comment->user->username }}"
                            class="h-8 w-8 shrink-0 rounded-full object-cover"
                        />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <a
                                    href="{{ route('profile.show', $comment->user) }}"
                                    class="truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white"
                                >{{ $comment->user->profile->name ?? $comment->user->username }}</a>
                                <time class="shrink-0 text-xs text-gray-500 dark:text-gray-400">{{ $comment->created_at->diffForHumans() }}</time>
                            </div>
                            <p class="text-sm wrap-anywhere text-gray-700 dark:text-gray-300">
                                {{ $comment->comment }}
                            </p>
                        </div>
                        @if ($comment->canBeDeletedBy(auth()->user()))
                            <x-button
                                variant="ghost"
                                size="icon"
                                popovertarget="delete-comment-{{ $comment->id }}"
                                aria-label="Delete comment by {{ $comment->user->username }}"
                            >
                                <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3" />
                                </svg>
                            </x-button>
                            <div
                                id="delete-comment-{{ $comment->id }}"
                                popover
                                role="dialog"
                                aria-labelledby="delete-comment-{{ $comment->id }}-title"
                                class="confirm-dialog"
                            >
                                <h3 id="delete-comment-{{ $comment->id }}-title" class="text-lg font-semibold">
                                    Delete this comment?
                                </h3>
                                <form
                                    method="POST"
                                    action="{{ route('comment.destroy', $comment) }}"
                                    data-remove="Comment deleted."
                                    data-remove-count="[data-comment-count]"
                                    class="mt-6 flex justify-end gap-3"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <x-button
                                        variant="secondary"
                                        popovertarget="delete-comment-{{ $comment->id }}"
                                        popovertargetaction="hide"
                                        autofocus
                                    >Keep it</x-button>
                                    <x-button variant="danger" type="submit">Delete comment</x-button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">No comments yet.</p>
                @endforelse
            </div>
        </div>

        @guest
            @include('blogs._cta')
        @endguest
    </div>

    <script>
        document.getElementById('share-entry-btn')?.addEventListener('click', async () => {
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: 'Shared entry on Ediary',
                        url: window.location.href,
                    });

                    return;
                } catch {
                    // Fall through to clipboard fallback when share is cancelled or unsupported.
                }
            }

            await navigator.clipboard.writeText(window.location.href);
            window.toast?.({ type: 'success', message: 'Link copied to clipboard.' });
        });
    </script>
@endsection
