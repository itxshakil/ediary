{{-- Earlier entries from today's date (LookBackService). --}}
@props(['memories'])

<section aria-labelledby="on-this-day">
    <h2 id="on-this-day" class="mb-3 text-lg font-semibold">On this day</h2>
    <div @class(['depth-carousel' => count($memories) > 1])>
        @foreach ($memories as $memory)
            <div>
                <p class="mb-2 text-sm text-gray-600 dark:text-gray-300">{{ $memory['label'] }}</p>
                <x-diary-card :entry="$memory['entry']" />
            </div>
        @endforeach
    </div>
</section>
