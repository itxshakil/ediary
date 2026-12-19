{{-- Summarises recent entries with the browser's own model; look-back.js shows it where that exists. --}}
<section data-look-back="{{ route('diary.recent') }}" aria-labelledby="look-back" class="mb-8" hidden>
    <x-card>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 id="look-back" class="text-lg font-semibold text-gray-900 dark:text-white">Look back</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    A few points from your last 30 days. Your browser writes them on this device, so your entries aren't
                    sent to an AI service. Works best in English.
                </p>
                <p data-look-back-download class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    The first time, your browser downloads its model. That is large, so use Wi-Fi.
                </p>
            </div>
            <x-button variant="secondary">Look back</x-button>
        </div>
        <ul class="mt-4 list-disc space-y-2 pl-5 text-gray-800 empty:hidden dark:text-gray-200"></ul>
        <p role="status" class="mt-3 text-sm text-gray-500 empty:hidden dark:text-gray-400"></p>
    </x-card>
</section>
