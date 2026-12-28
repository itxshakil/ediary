{{-- The one form for writing. Saving, drafts and offline work live in entry-form.js; `kind` is explained there.
     data-gramm and friends ask Grammarly and LanguageTool, which send text to their own servers, to stay out.
     The choices sit behind small buttons whose sheets are part of the form, so it works without JS. --}}
@props(['kind' => '', 'entry' => null, 'prompt' => null, 'compact' => false, 'returnTo' => null, 'continue' => false])

@php
    use App\Enums\Mood;
    use App\Enums\Privacy;

    $guest = $kind === 'guest';
    $editing = $kind === 'edit';
    // Kept on the device for whoever opens it, so nothing from the session may be in it.
    $stored = $kind === 'offline';

    $old = fn (string $key, mixed $default = null) => $stored ? $default : old($key, $default);
    $title = $old('title', $entry?->title ?? $prompt);
    $mood = Mood::tryFrom((string) $old('mood', $entry?->mood?->value));
    $tags = $old('tags', $entry?->tag_list);
    $privacy = Privacy::tryFrom((string) $old('privacy', $entry?->privacy->value)) ?? Privacy::Private;
    $open = ! $compact || $errors->any();
    $audience = [
        'private' => 'Only you',
        'followers' => 'People you accepted',
        'public' => 'Everyone, in Explore too',
        'unlisted' => 'Anyone you send the link to',
    ];
@endphp

<form
    method="{{ $guest ? 'GET' : 'POST' }}"
    action="{{ $guest ? route('register') : ($editing ? route('diary.update', $entry) : route('diary.store', absolute: ! $stored)) }}"
    data-entry-form="{{ $kind }}"
    @unless ($guest || $stored) data-busy-submit @endunless
    @if ($compact || $editing) data-warn-unsaved @endif
    data-composer="{{ $compact ? 'compact' : 'full' }}"
    @if ($open) data-open @endif
    @if ($continue) data-continue @endif
    data-nudges='@json(config('prompts.nudges'))'
    {{ $attributes->class(['composer']) }}
>
    @if ($guest)
        {{-- The fields have no name, so submitting never puts the text in the sign-up URL. --}}
        <input type="hidden" name="next" value="{{ route('diary.create', absolute: false) }}" />
    @elseif (! $stored)
        @csrf
    @endif
    @if ($editing)
        @method('PUT')
        <input type="hidden" name="return_to" value="{{ $returnTo }}" />
    @endif

    <div class="composer-focusbar">
        <span data-word-count class="text-sm text-gray-500 tabular-nums dark:text-gray-400"></span>
        <x-button variant="ghost" data-focus-leave><x-icon name="collapse" class="size-4" /> Leave focus</x-button>
    </div>

    <div class="composer-more">
        @unless ($editing)
            <p
                data-draft-back
                hidden
                class="flex items-center justify-between gap-3 text-sm text-gray-600 dark:text-gray-300"
            >
                Your draft is back
                <button
                    type="button"
                    data-draft-clear
                    popovertarget="clear-draft"
                    class="min-h-11 cursor-pointer font-medium text-primary-600 dark:text-primary-400"
                >
                    Start over
                </button>
            </p>
        @endunless
        <div class="flex items-center gap-3">
            <label for="title" class="sr-only">Title</label>
            <input
                type="text"
                id="title"
                data-gramm="false"
                data-gramm_editor="false"
                data-enable-grammarly="false"
                data-lt-active="false"
                @unless ($guest) name="title" @endunless
                value="{{ $title }}"
                maxlength="255"
                placeholder="Title"
                class="composer-title min-w-0 flex-1"
            />
            @unless ($editing)
                {{-- entry-form.js shows it once the text is kept. A tick is enough where the title needs the room. --}}
                <span
                    data-draft-status
                    hidden
                    class="flex shrink-0 items-center gap-1 text-xs text-gray-500 dark:text-gray-400"
                    title="Saved on this device"
                >
                    <x-icon name="check" class="size-4" />
                    <span role="status" class="max-sm:sr-only"></span>
                </span>
            @endunless
            <x-button variant="ghost" size="icon" data-focus-toggle aria-label="Focus mode" title="Focus mode"
                ><x-icon name="expand"
            /></x-button>
        </div>
        <x-form.error name="title" class="mb-2" />
    </div>

    <label for="entry" class="sr-only">Entry</label>
    <textarea
        id="entry"
        data-gramm="false"
        data-gramm_editor="false"
        data-enable-grammarly="false"
        data-lt-active="false"
        @unless ($guest) name="entry" @endunless
        rows="1"
        class="composer-text notebook"
        placeholder="How was your day?"
        required
        @unless ($compact) autofocus @endunless
    >{{ $old('entry', $entry?->entry) }}</textarea>
    {{-- Above the buttons, which cover the end of the form. --}}
    @foreach (['entry', 'mood', 'tags', 'privacy', 'written_on'] as $field)
        <x-form.error :name="$field" />
    @endforeach

    <div class="composer-more composer-bar">
        {{-- One question after a pause (nudges.js). It lies over the text's margin, so nothing moves. --}}
        <div data-nudge hidden class="composer-nudge">
            <button type="button" data-nudge-use>
                <x-icon name="idea" class="size-4" />
                <span data-nudge-text role="status"></span>
            </button>
            <button type="button" data-nudge-off aria-label="No more questions today" title="No more questions today">
                <x-icon name="close" class="size-4" />
            </button>
        </div>

        <div class="composer-tools">
            @unless ($guest || $editing)
                <button
                    type="button"
                    class="chip"
                    popovertarget="entry-day"
                    data-option="written_on"
                    @if ($old('written_on')) data-set @endif
                >
                    <x-icon name="calendar" class="size-4" />
                    <span data-option-label data-empty="Today">Today</span>
                </button>
            @endunless
            @unless ($guest)
                <button
                    type="button"
                    class="chip"
                    popovertarget="entry-mood"
                    data-option="mood"
                    @if ($mood) data-set @endif
                >
                    <x-icon name="smile" class="size-4" data-option-icon />
                    <span
                        data-option-label
                        data-empty="Mood"
                    >{{ $mood ? $mood->emoji() . ' ' . $mood->label() : 'Mood' }}</span>
                </button>
                <button
                    type="button"
                    class="chip"
                    popovertarget="entry-tags"
                    data-option="tags"
                    @if ($tags) data-set @endif
                >
                    <x-icon name="tag" class="size-4" />
                    <span class="max-w-32 truncate" data-option-label data-empty="Tags">{{ $tags ?: 'Tags' }}</span>
                </button>
                <button
                    type="button"
                    class="chip"
                    popovertarget="entry-privacy"
                    data-option="privacy"
                    @if ($privacy !== Privacy::Private) data-set @endif
                >
                    <x-icon name="lock" class="size-4" data-option-icon />
                    <span data-option-label data-empty="{{ Privacy::Private->label() }}"
                        >{{ $privacy === Privacy::Private ? '' : $privacy->emoji() . ' ' }}{{ $privacy->label() }}</span>
                </button>
            @endunless
            @unless ($editing || $stored)
                <button type="button" class="chip" popovertarget="entry-idea">
                    <x-icon name="idea" class="size-4" />
                    <span data-option-label>Ideas</span>
                </button>
            @endunless
            @unless ($stored)
                <x-dictate-button target="entry" />
            @endunless
        </div>

        <div class="composer-actions">
            @if ($editing)
                <x-button variant="ghost" href="{{ url($returnTo) }}">Cancel</x-button>
            @endif
            <x-button type="submit">{{ $editing ? 'Save changes' : 'Save entry' }}</x-button>
        </div>

        <p data-offline-note class="hidden w-full text-sm text-amber-700 dark:text-amber-300">
            You're offline. This is saved on your device and added when you're back.
        </p>
    </div>

    @unless ($editing)
        <div id="clear-draft" popover role="dialog" aria-labelledby="clear-draft-title" class="confirm-dialog">
            <h2 id="clear-draft-title" class="text-lg font-semibold">Delete this draft?</h2>
            <div class="mt-6 flex justify-end gap-3">
                <x-button variant="secondary" popovertarget="clear-draft" popovertargetaction="hide" autofocus
                    >Keep it</x-button>
                <x-button variant="danger" data-draft-delete>Delete draft</x-button>
            </div>
        </div>
    @endunless

    @unless ($guest || $editing)
        <div id="entry-day" popover class="sheet">
            <label for="written_on" class="mb-2 block text-sm font-semibold">Which day is this about?</label>
            <div class="chip-row mb-3">
                <button type="button" class="chip" data-day="0">Today</button>
                <button type="button" class="chip" data-day="1">Yesterday</button>
            </div>
            {{-- entry-options.js sets the latest day, because the offline page can be days old. --}}
            <input
                type="date"
                id="written_on"
                name="written_on"
                value="{{ $old('written_on') }}"
                class="min-h-11 field"
            />
        </div>
    @endunless

    @unless ($guest)
        <div id="entry-mood" popover class="sheet">
            <x-mood-picker :selected="$mood?->value" />
        </div>

        <div id="entry-tags" popover class="sheet" data-tag-editor>
            <label for="tags" class="mb-2 block text-sm font-semibold" data-tag-label>Tags</label>
            {{-- Commas between tags. tag-editor.js turns this into chips and hides it. --}}
            <input type="text" id="tags" name="tags" value="{{ $tags }}" class="field" data-tag-field />
            <div data-tag-ui hidden>
                <input
                    type="text"
                    id="tag-input"
                    data-tag-input
                    placeholder="Type a tag, then Enter"
                    enterkeyhint="done"
                    class="field"
                />
                <div class="tag-list mt-3 empty:hidden" data-tag-list></div>
                <div class="chip-row mt-3">
                    @foreach (['gratitude', 'work', 'family', 'health', 'goals', 'travel'] as $tag)
                        <button type="button" data-tag="{{ $tag }}" class="chip">#{{ $tag }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        <div id="entry-privacy" popover class="sheet">
            <fieldset>
                <legend class="mb-2 text-sm font-semibold">Who can read this?</legend>
                @foreach (Privacy::cases() as $option)
                    <label class="option">
                        <input
                            type="radio"
                            name="privacy"
                            value="{{ $option->value }}"
                            data-label="{{ $option->emoji() }} {{ $option->label() }}"
                            @checked($option === $privacy)
                        />
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium">{{ $option->label() }}</span>
                            <span class="block text-sm text-gray-500 dark:text-gray-400">{{ $audience[$option->value] }}</span>
                        </span>
                        <span aria-hidden="true">{{ $option->emoji() }}</span>
                    </label>
                @endforeach
            </fieldset>
            {{-- Hidden by CSS while the entry is private, when nobody else could comment. --}}
            <div class="comments-switch mt-2 border-t border-gray-200 pt-2 dark:border-gray-700">
                <input type="hidden" name="allow_comments" value="0" />
                <label class="option justify-between">
                    Allow comments
                    <input
                        type="checkbox"
                        name="allow_comments"
                        value="1"
                        role="switch"
                        class="switch"
                        @checked($old('allow_comments', $entry->allow_comments ?? true))
                    />
                </label>
            </div>
        </div>
    @endunless

    @unless ($editing || $stored)
        <x-writing-prompt id="entry-idea" />
    @endunless
</form>
