@props(['title', 'subtitle' => null])

<div {{ $attributes->class(['bg-primary-700 py-16 text-center text-white sm:py-20']) }}>
    <div class="container mx-auto px-4">
        <h1 class="text-4xl font-bold sm:text-5xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mx-auto mt-4 max-w-2xl text-lg text-primary-100">{{ $subtitle }}</p>
        @endif
        @if ($slot->isNotEmpty())
            <div class="mt-8">{{ $slot }}</div>
        @endif
    </div>
</div>
