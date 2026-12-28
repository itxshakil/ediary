{{-- The frame around every account form: one calm column with the form as its only focus. --}}
@props(['title', 'subtitle' => null])

<div {{ $attributes->class(['mx-auto flex min-h-[70dvh] w-full max-w-md flex-col justify-center px-4 py-10']) }}>
    <x-icon name="book" class="text-primary-600 dark:text-primary-400 mb-4 size-10" />
    <h1 class="text-3xl font-semibold">{{ $title }}</h1>
    @if ($subtitle)
        <p class="mt-2 text-gray-600 dark:text-gray-300">{{ $subtitle }}</p>
    @endif
    <div class="mt-8">{{ $slot }}</div>
</div>
