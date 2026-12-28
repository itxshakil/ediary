@extends('layouts.app')
@section('robots', 'noindex, nofollow')
@section('title', 'Import entries')
@section('content')
    <div class="container mx-auto max-w-xl px-4 py-8">
        <x-page-header title="Import entries" subtitle="Nothing has been added yet." />

        <x-card>
            <dl class="space-y-3">
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600 dark:text-gray-300">In this file</dt>
                    <dd class="font-medium">{{ number_format($total) }} {{ Str::plural('entry', $total) }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600 dark:text-gray-300">Written</dt>
                    <dd class="text-right font-medium">
                        {{ $from->isSameDay($to) ? $from->format('j M Y') : $from->format('j M Y') . ' to ' . $to->format('j M Y') }}
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600 dark:text-gray-300">Already in your diary</dt>
                    <dd class="font-medium">{{ number_format($total - $new) }}</dd>
                </div>
            </dl>

            @if ($shared > 0)
                <p class="mt-5 text-sm text-gray-600 dark:text-gray-300">
                    {{ number_format($shared) }} {{ $shared === 1 ? 'was shared and comes' : 'were shared and come' }} back
                    as private. You can share {{ $shared === 1 ? 'it' : 'them' }} again afterwards.
                </p>
            @endif
            @if ($new === 0)
                <p class="mt-5 text-sm text-gray-600 dark:text-gray-300">You already have everything in this file.</p>
            @endif

            <div class="mt-6 flex flex-wrap gap-3">
                @if ($new > 0)
                    <form method="POST" action="{{ route('import.confirm') }}" data-busy-submit>
                        @csrf
                        <x-button type="submit">Add {{ number_format($new) }} {{ Str::plural('entry', $new) }}</x-button>
                    </form>
                @endif
                <form method="POST" action="{{ route('import.destroy') }}">
                    @csrf
                    @method('DELETE')
                    <x-button
                        type="submit"
                        variant="secondary"
                    >{{ $new > 0 ? 'Cancel' : 'Back to Settings' }}</x-button>
                </form>
            </div>
        </x-card>
    </div>
@endsection
