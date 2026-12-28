{{-- One setting: what it is now, and the form that changes it once opened. --}}
@props(['icon', 'title', 'value' => null, 'open' => false])

<details {{ $attributes->class(['settings-row']) }} @if ($open) open @endif>
    <summary>
        <x-icon :name="$icon" class="size-5 text-gray-500 dark:text-gray-400" />
        <span class="font-medium">{{ $title }}</span>
        <span class="ml-auto min-w-0 truncate text-sm text-gray-600 dark:text-gray-300">{{ $value }}</span>
        <x-icon name="chevron" class="settings-chevron size-4 text-gray-500 dark:text-gray-400" />
    </summary>
    <div class="px-5 pt-1 pb-5 sm:pl-13">{{ $slot }}</div>
</details>
