@php
    $filtering = collect(['date_range', 'mood', 'privacy', 'has_title'])->contains(fn ($name) => request()->filled($name))
        || ! in_array(request('sort', 'newest'), ['newest', null], true);
@endphp

{{-- Search & Filter Component --}}
<div class="mb-6 rounded-2xl border border-gray-200/70 bg-white p-6 shadow-sm dark:border-gray-700/60 dark:bg-gray-800">
    <form action="{{ route('diary.search') }}" method="GET" role="search">
        {{-- Main Search Bar --}}
        <div class="mb-4 flex items-center gap-3">
            <div class="relative flex-1">
                <svg
                    class="absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-gray-400"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                    />
                </svg>

                <label for="search-input" class="sr-only">Search your diary entries</label>
                <input
                    type="text"
                    name="q"
                    id="search-input"
                    value="{{ is_string(request('q')) ? request('q') : '' }}"
                    placeholder="Search your diary entries..."
                    class="field pr-4 pl-12"
                />
            </div>

            <x-button size="lg" type="submit"> Search </x-button>
        </div>

        {{-- Advanced Filters --}}
        <details class="search-filters" {{ $filtering ? 'open' : '' }}>
            <summary class="chip">
                Filters
                <svg aria-hidden="true" class="search-filters-chevron size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                </svg>
            </summary>
            <div class="mt-4 space-y-5 border-t border-gray-200/70 pt-5 dark:border-gray-700/60">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    {{-- Date Range --}}
                    <div>
                        <label
                            for="filter-date_range"
                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Date Range
                        </label>
                        <select id="filter-date_range" name="date_range" class="field">
                            <option value="">All time</option>
                            <option value="today" {{ request('date_range') == 'today' ? 'selected' : '' }}>
                                Today
                            </option>
                            <option value="week" {{ request('date_range') == 'week' ? 'selected' : '' }}>
                                This week
                            </option>
                            <option value="month" {{ request('date_range') == 'month' ? 'selected' : '' }}>
                                This month
                            </option>
                            <option value="year" {{ request('date_range') == 'year' ? 'selected' : '' }}>
                                This year
                            </option>
                            <option value="custom" {{ request('date_range') == 'custom' ? 'selected' : '' }}>
                                Custom range
                            </option>
                        </select>
                    </div>

                    {{-- Mood --}}
                    <div>
                        <label
                            for="filter-mood"
                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Mood
                        </label>
                        <select id="filter-mood" name="mood" class="field select-rich">
                            <option value="">All moods</option>
                            @foreach (\App\Enums\Mood::cases() as $mood)
                                <option value="{{ $mood->value }}" @selected(request('mood') === $mood->value)>
                                    {{ $mood->emoji() }} {{ $mood->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Privacy --}}
                    <div>
                        <label
                            for="filter-privacy"
                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Privacy
                        </label>
                        <select id="filter-privacy" name="privacy" class="field select-rich">
                            <option value="">All entries</option>
                            @foreach (\App\Enums\Privacy::cases() as $privacy)
                                <option value="{{ $privacy->value }}" @selected(request('privacy') === $privacy->value)>
                                    {{ $privacy->emoji() }} {{ $privacy->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Sort --}}
                    <div>
                        <label
                            for="filter-sort"
                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Sort By
                        </label>
                        <select id="filter-sort" name="sort" class="field">
                            <option value="newest" {{ request('sort') == 'newest' ? 'selected' : '' }}>
                                Newest first
                            </option>
                            <option value="oldest" {{ request('sort') == 'oldest' ? 'selected' : '' }}>
                                Oldest first
                            </option>
                            <option value="longest" {{ request('sort') == 'longest' ? 'selected' : '' }}>
                                Longest entries
                            </option>
                            <option value="shortest" {{ request('sort') == 'shortest' ? 'selected' : '' }}>
                                Shortest entries
                            </option>
                        </select>
                    </div>
                </div>

                {{-- Custom Date --}}
                <div class="search-filters-dates grid grid-cols-2 gap-4">
                    <div>
                        <label
                            for="filter-date_from"
                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >From</label>
                        <input
                            id="filter-date_from"
                            type="date"
                            name="date_from"
                            value="{{ is_string(request('date_from')) ? request('date_from') : '' }}"
                            class="field"
                        />
                    </div>
                    <div>
                        <label
                            for="filter-date_to"
                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >To</label>
                        <input
                            id="filter-date_to"
                            type="date"
                            name="date_to"
                            value="{{ is_string(request('date_to')) ? request('date_to') : '' }}"
                            class="field"
                        />
                    </div>
                </div>

                {{-- Title --}}
                <div class="flex flex-wrap items-center gap-6">
                    <label class="flex cursor-pointer items-center gap-2">
                        <input
                            type="checkbox"
                            name="has_title"
                            value="1"
                            {{ request('has_title') ? 'checked' : '' }}
                            class="text-primary-600 focus:ring-primary-500/60 h-4 w-4 rounded focus:ring-2"
                        />
                        <span class="text-sm text-gray-700 dark:text-gray-300">📝 Has title</span>
                    </label>
                </div>

                {{-- Actions --}}
                <div class="flex gap-3 pt-2">
                    <x-button type="submit"> Apply Filters </x-button>

                    <x-button variant="ghost" href="{{ route('home') }}">Clear All</x-button>
                </div>
            </div>
        </details>
    </form>
</div>
