@extends('layouts.app')
@section('title', 'Your journal')
@section('content')
    @php($hasExtras = $memories->isNotEmpty())

    <div @class(['container mx-auto px-4 py-6 sm:py-8', $hasExtras ? 'max-w-6xl' : 'max-w-3xl'])>
        <h1 class="sr-only">Your journal</h1>

        <x-waiting-entries />

        <div @class(['grid items-start gap-8', 'lg:grid-cols-[minmax(0,1fr)_22rem]' => $hasExtras])>
            <div class="min-w-0 space-y-6">
                <x-streak-counter
                    :streak="$streak"
                    :today-written="$todayWritten"
                    :week="$week"
                    :goal-reached="$goalReached"
                    data-dim
                />
                <div>
                    <x-entry-form compact />
                    @if ($todaysEntry)
                        <x-button
                            variant="ghost"
                            href="{{ route('diary.edit', ['diary' => $todaysEntry, 'continue' => 1]) }}"
                            class="mt-2"
                            data-dim
                        ><x-icon name="edit" class="size-4" /> Add to today's entry</x-button>
                    @endif
                </div>

                <div class="space-y-4" data-dim>
                    @forelse ($entries as $entry)
                        <x-diary-card :entry="$entry" />
                    @empty
                        <x-empty-state
                            title="Your first entry is just for you"
                            body="Write a few lines about today. Nobody else can read them."
                        />
                    @endforelse
                </div>

                <x-diary-paginator :collection="$entries" />
            </div>

            @if ($hasExtras)
                <aside class="min-w-0" data-dim>
                    <x-on-this-day :memories="$memories" />
                </aside>
            @endif
        </div>

        <x-install-prompt class="mt-8" />
    </div>
@endsection
