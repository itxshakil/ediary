{{-- Summarises recent entries with the browser's own model; look-back.js shows it where that exists. --}}
<section data-look-back="{{ route('diary.recent') }}" aria-labelledby="look-back" hidden>
    <x-card>
        <div class="flex items-center gap-1">
            <h2 id="look-back" class="text-lg font-semibold">Your last 30 days</h2>
            <x-tip label="How the summary is made">
                Your browser writes it on this device, so your entries aren't sent to an AI service. It works best in
                English.
                <span data-look-back-download>The first time, it downloads a large model, so use Wi-Fi.</span>
            </x-tip>
        </div>
        <ul class="mt-2 list-disc space-y-2 pl-5 empty:hidden"></ul>
        <p role="status" class="mt-3 text-sm text-gray-600 empty:hidden dark:text-gray-300"></p>
        <x-button variant="secondary" class="mt-3" data-look-back-start>Sum up my entries</x-button>
    </x-card>
</section>
