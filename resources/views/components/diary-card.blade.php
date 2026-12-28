@props(['entry', 'showOwner' => false])

@php
    use App\Enums\Privacy;

    $minutes = (int) ceil(str_word_count($entry->entry) / 200);
    $isLong = mb_strlen($entry->entry) > 280 || mb_substr_count($entry->entry, "\n") > 2;
    $isMine = ! $showOwner && $entry->user_id === auth()->id();
    // Every entry starts private, so only the exception is worth pointing out.
    $isShared = $isMine && $entry->privacy !== Privacy::Private;
@endphp

<article class="diary-card">
    <div class="diary-card-inner">
        {{-- Calendar-style date, localised to the reader's timezone by relative-dates.js --}}
        <time
            class="diary-card-date"
            datetime="{{ $entry->created_at->toISOString() }}"
            data-time="{{ $entry->created_at->toISOString() }}"
        >
            <span class="diary-card-date-day" data-date-part="day">{{ $entry->created_at->format('j') }}</span>
            <span class="diary-card-date-month" data-date-part="month">{{ $entry->created_at->format('M') }}</span>
            <span class="diary-card-date-weekday" data-date-part="weekday">{{ $entry->created_at->format('D') }}</span>
        </time>

        <div class="diary-card-body">
            @if ($showOwner || $entry->mood || $isShared)
                <header class="diary-card-header">
                    @if ($showOwner)
                        <a href="{{ route('profile.show', $entry->owner->username) }}" class="diary-card-owner">
                            <img src="{{ $entry->owner->profile->image }}" alt="" class="diary-card-owner-avatar" />
                            {{ $entry->owner->profile->name ?? $entry->owner->username }}
                        </a>
                    @endif

                    <div class="diary-card-badges">
                        @if ($isShared)
                            <span class="diary-card-privacy">
                                <span aria-hidden="true">{{ $entry->privacy->emoji() }}</span>
                                {{ $entry->privacy->label() }}
                            </span>
                        @endif
                        @if ($entry->mood)
                            <{{ $showOwner ? 'span' : 'a' }}
                                @unless ($showOwner) href="{{ route('diary.mood', $entry->mood) }}" @endunless
                                class="diary-card-mood"
                            >
                                <span aria-hidden="true">{{ $entry->mood->emoji() }}</span>
                                {{ $entry->mood->label() }}
                            </{{ $showOwner ? 'span' : 'a' }}>
                        @endif
                    </div>
                </header>
            @endif

            @if ($entry->title)
                <h3 class="diary-card-title">{{ $entry->title }}</h3>
            @endif

            @if ($isLong)
                {{-- Native disclosure: no JS, animates open where ::details-content is supported --}}
                <details class="diary-card-details">
                    <summary>
                        <p class="diary-card-text diary-card-excerpt">{{ $entry->entry }}</p>
                        <span class="diary-card-toggle" aria-hidden="true"></span>
                        <span class="sr-only">Show the full entry</span>
                    </summary>
                    <p class="diary-card-text">{{ $entry->entry }}</p>
                </details>
            @else
                <p class="diary-card-text">{{ $entry->entry }}</p>
            @endif

            @if ($entry->tags->isNotEmpty() || $minutes > 1 || $isMine)
                <footer class="diary-card-footer">
                    @if ($entry->tags->isNotEmpty())
                        <div class="diary-card-tags">
                            @foreach ($entry->tags as $tag)
                                @if ($showOwner)
                                    <span class="chip-tag">#{{ $tag->name }}</span>
                                @else
                                    <a href="{{ route('diary.tag', $tag->name) }}" class="chip-tag"
                                        >#{{ $tag->name }}</a>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    @if ($minutes > 1)
                        <span class="diary-card-reading">{{ $minutes }} min read</span>
                    @endif

                    @if ($isMine)
                        <div class="diary-card-actions">
                            @if ($isShared)
                                <x-button
                                    variant="ghost"
                                    size="icon"
                                    href="{{ route('diary.public', $entry) }}"
                                    aria-label="Open shared page"
                                    title="Open shared page"
                                >
                                    <x-icon name="link" />
                                </x-button>
                            @endif
                            <x-button
                                variant="ghost"
                                size="icon"
                                href="{{ route('diary.edit', $entry) }}"
                                aria-label="Edit"
                                title="Edit"
                            >
                                <x-icon name="edit" />
                            </x-button>
                        </div>
                    @endif
                </footer>
            @endif
        </div>
    </div>
</article>
