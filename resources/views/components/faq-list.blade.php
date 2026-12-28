{{-- Questions from config/faq.php that open to their answers. --}}
@props(['questions', 'heading' => 'h2'])

<div {{ $attributes->class(['faq-list']) }}>
    @foreach ($questions as $faq)
        <details class="faq-row">
            <summary>
                <{{ $heading }} class="font-semibold">{{ $faq['q'] }}</{{ $heading }}>
                <x-icon name="chevron" class="row-chevron size-5 shrink-0 text-gray-500 dark:text-gray-400" />
            </summary>
            <p>{!! Str::inlineMarkdown($faq['a']) !!}</p>
        </details>
    @endforeach
</div>
