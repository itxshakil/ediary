{{-- Shown by pwa.js once someone has written and the browser can install, until it is dismissed for good. --}}
<div
    data-install-prompt
    @if (\App\Support\PushService::isSetUp()) data-push-key="{{ config('webpush.vapid.public_key') }}" @endif
    hidden
    {{ $attributes }}
>
    <div class="flex items-center gap-3 rounded-2xl bg-gray-100 p-4 dark:bg-gray-800">
        <img src="{{ asset('icons/app/any-192.png') }}" alt="" width="40" height="40" class="size-10 rounded-xl" />
        <p class="min-w-0 flex-1 text-sm">
            <span data-install-title class="block font-semibold">Install Ediary</span>
            <span data-install-body class="block text-gray-600 dark:text-gray-300"
                >Write with one tap, even offline.</span>
        </p>
        <x-button variant="secondary" data-install-action>Install</x-button>
        <x-button variant="ghost" size="icon" data-install-dismiss aria-label="Don't show this again"
            ><x-icon name="close"
        /></x-button>
    </div>
</div>
