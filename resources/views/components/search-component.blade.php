@php
    $text = fn (string $name): string => is_string(request($name)) ? request($name) : '';
    $filtering = collect(['date_range', 'mood', 'privacy', 'has_title'])->contains(fn (string $name): bool => request()->filled($name))
        || ! in_array(request('sort', 'newest'), ['newest', null], true);
    $selects = [
        'date_range' => ['When', ['' => 'All time', 'today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'year' => 'This year', 'custom' => 'Custom dates']],
        'mood' => ['Mood', ['' => 'Any mood'] + collect(\App\Enums\Mood::cases())->mapWithKeys(fn ($mood) => [$mood->value => $mood->emoji() . ' ' . $mood->label()])->all()],
        'privacy' => ['Who can read', ['' => 'Anyone'] + collect(\App\Enums\Privacy::cases())->mapWithKeys(fn ($privacy) => [$privacy->value => $privacy->emoji() . ' ' . $privacy->label()])->all()],
        'sort' => ['Order', ['newest' => 'Newest first', 'oldest' => 'Oldest first', 'longest' => 'Longest first', 'shortest' => 'Shortest first']],
    ];
@endphp

<form action="{{ route('diary.search') }}" method="GET" role="search" {{ $attributes->class(['mb-6']) }}>
    <div class="relative">
        <x-icon
            name="search"
            class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-gray-500 dark:text-gray-400"
        />
        <label for="search-input" class="sr-only">Search your entries</label>
        <input
            type="search"
            name="q"
            id="search-input"
            value="{{ $text('q') }}"
            placeholder="Search your entries"
            enterkeyhint="search"
            class="min-h-12 field pr-4 pl-12"
        />
    </div>

    <details class="search-filters mt-2" {{ $filtering ? 'open' : '' }}>
        <summary class="chip">
            <x-icon name="filter" class="size-4" />
            Filters
            <x-icon name="chevron" class="search-filters-chevron size-4" />
        </summary>
        <div class="space-y-4 pt-4">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($selects as $name => [$label, $options])
                    <div>
                        <x-form.label for="filter-{{ $name }}">{{ $label }}</x-form.label>
                        <select id="filter-{{ $name }}" name="{{ $name }}" class="select-rich min-h-11 field">
                            @foreach ($options as $value => $option)
                                <option value="{{ $value }}" @selected($text($name) === $value)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>

            <div class="search-filters-dates grid grid-cols-2 gap-3">
                @foreach (['date_from' => 'From', 'date_to' => 'To'] as $name => $label)
                    <div>
                        <x-form.label for="filter-{{ $name }}">{{ $label }}</x-form.label>
                        <input
                            id="filter-{{ $name }}"
                            type="date"
                            name="{{ $name }}"
                            value="{{ $text($name) }}"
                            class="min-h-11 field"
                        />
                    </div>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        name="has_title"
                        value="1"
                        @checked(request('has_title'))
                        class="size-5 rounded"
                    />
                    Only with a title
                </label>
                <div class="ml-auto flex gap-2">
                    @if ($filtering || $text('q') !== '')
                        <x-button variant="ghost" href="{{ url('/diaries') }}">Clear</x-button>
                    @endif
                    <x-button variant="secondary" type="submit">Show entries</x-button>
                </div>
            </div>
        </div>
    </details>
</form>
