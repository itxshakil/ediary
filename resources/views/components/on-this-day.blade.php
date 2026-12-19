{{-- Earlier entries from today's date (LookBackService). --}}
@props(['memories'])

<section aria-labelledby="on-this-day" class="mb-8">
    <h2 id="on-this-day" class="mb-3 text-lg font-semibold text-gray-900 dark:text-white">On this day</h2>
    <div class="space-y-4">
        @foreach ($memories as $memory)
            <div>
                <p class="mb-2 text-sm font-medium text-gray-500 dark:text-gray-400">{{ $memory['label'] }}</p>
                <x-diary-card :entry="$memory['entry']" />
            </div>
        @endforeach
    </div>
</section>
