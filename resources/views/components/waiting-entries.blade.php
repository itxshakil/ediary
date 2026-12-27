{{-- Entries written offline that haven't reached the server. Filled from this device by waiting-entries.js. --}}
<section
    data-waiting-entries
    hidden
    aria-labelledby="waiting-heading"
    {{ $attributes->class(['mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-5 dark:border-amber-700/60 dark:bg-amber-900/20']) }}
>
    <div class="flex items-center justify-between gap-4">
        <h2 id="waiting-heading" class="font-semibold text-gray-900 dark:text-white">Waiting to sync</h2>
        <x-button size="sm" variant="secondary" data-waiting-retry>Sync now</x-button>
    </div>
    <ul data-waiting-list class="mt-2 divide-y divide-amber-200 dark:divide-amber-800/60"></ul>

    <template>
        <li class="flex items-start gap-3 py-3 last:pb-0">
            <details class="min-w-0 flex-1">
                <summary
                    class="cursor-pointer truncate text-sm font-medium text-gray-900 dark:text-white"
                    data-waiting-title
                ></summary>
                <p
                    class="mt-2 text-sm wrap-anywhere whitespace-pre-wrap text-gray-700 dark:text-gray-300"
                    data-waiting-text
                ></p>
                <p class="mt-1 text-sm text-red-700 dark:text-red-300" data-waiting-error hidden></p>
            </details>
            <x-button size="sm" variant="ghost" data-waiting-remove>Remove</x-button>
        </li>
    </template>

    <dialog class="confirm-dialog" data-waiting-dialog aria-labelledby="waiting-dialog-title">
        <form method="dialog">
            <h2 id="waiting-dialog-title" class="text-lg font-semibold">Remove this entry?</h2>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                It was never saved to your diary, so it will be gone.
            </p>
            <div class="mt-6 flex justify-end gap-3">
                <x-button variant="secondary" type="submit" value="keep" autofocus>Keep it</x-button>
                <x-button variant="danger" type="submit" value="remove">Remove entry</x-button>
            </div>
        </form>
    </dialog>
</section>
