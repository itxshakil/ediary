{{-- A heart that fills with liquid when its button has aria-pressed="true" (see app.css). --}}
@php
    $heart = 'M12 20.5C5.5 16 2.5 12.4 2.5 8.6 2.5 5.8 4.7 3.5 7.5 3.5c1.8 0 3.5 1 4.5 2.5 1-1.5 2.7-2.5 4.5-2.5 2.8 0 5 2.3 5 5.1 0 3.8-3 7.4-9.5 11.9z';
    $clip = uniqid('heart-');
@endphp

<svg {{ $attributes->class(['like-heart']) }} viewBox="0 0 24 24" aria-hidden="true">
    <clipPath id="{{ $clip }}">
        <path d="{{ $heart }}" />
    </clipPath>
    <g clip-path="url(#{{ $clip }})">
        {{-- Two wave lengths wide, so it can drift sideways while it rises. --}}
        <path class="like-heart-liquid" d="M-24 3q6-4 12 0t12 0 12 0 12 0V30H-24z" />
    </g>
    <path class="like-heart-outline" d="{{ $heart }}" />
</svg>
