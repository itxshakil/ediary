@extends('layouts.app')
@section('title', 'Edit entry')
@section('robots', 'noindex, nofollow')
@section('content')
    <div class="container mx-auto max-w-2xl px-4 py-8">
        <x-page-header
            title="Edit entry"
            :subtitle="'Written ' . $entry->writtenAt(auth()->user()->localTimezone())->format('j M Y')"
        />

        <x-card>
            <form
                method="POST"
                action="{{ route('diary.update', $entry) }}"
                data-entry-form="edit"
                data-warn-unsaved
                data-busy-submit
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="return_to" value="{{ $returnTo }}" />
                @include('diary._fields', ['entry' => $entry])

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <x-button variant="secondary" size="lg" href="{{ url($returnTo) }}">Cancel</x-button>
                    <x-button size="lg" type="submit">Save changes</x-button>
                </div>
            </form>
        </x-card>

        {{-- Without JS: open the panel, then confirm. hold-confirm.js swaps this for the hold button below. --}}
        <details data-hold-fallback class="mt-6 rounded-2xl border border-red-200 p-4 dark:border-red-900/60">
            <summary class="cursor-pointer text-sm font-semibold text-red-600 dark:text-red-400">
                Delete this entry
            </summary>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                This removes the entry, its tags, likes and comments for good. It can't be undone.
            </p>
            <form id="delete-entry" method="POST" action="{{ route('diary.destroy', $entry) }}" class="mt-4">
                @csrf
                @method('DELETE')
                <input type="hidden" name="return_to" value="{{ $returnTo }}" />
                <x-button variant="danger" type="submit">Yes, delete this entry</x-button>
            </form>
        </details>

        <section
            data-hold-panel
            hidden
            aria-labelledby="delete-heading"
            class="mt-6 rounded-2xl border border-red-200 p-4 dark:border-red-900/60"
        >
            <h2 id="delete-heading" class="text-sm font-semibold text-red-600 dark:text-red-400">Delete this entry</h2>
            <p id="delete-note" class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                This removes the entry, its tags, likes and comments for good. It can't be undone.
            </p>
            <x-button
                variant="danger"
                class="hold-confirm mt-4"
                data-hold-confirm="delete-entry"
                data-hold-dialog="delete-dialog"
                data-hold-status="delete-status"
                aria-describedby="delete-note"
            >Hold to delete</x-button>
            <p id="delete-status" role="status" class="mt-2 min-h-5 text-sm text-gray-600 dark:text-gray-400"></p>

            <dialog id="delete-dialog" class="confirm-dialog" aria-labelledby="delete-dialog-title">
                <h2 id="delete-dialog-title" class="text-lg font-semibold">Delete this entry?</h2>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">It will be gone for good.</p>
                <div class="mt-6 flex justify-end gap-3">
                    <x-button variant="secondary" data-dialog-close autofocus>Keep it</x-button>
                    <x-button variant="danger" type="submit" form="delete-entry">Delete entry</x-button>
                </div>
            </dialog>
        </section>
    </div>
@endsection
