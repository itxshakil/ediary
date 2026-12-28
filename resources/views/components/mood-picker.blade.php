@props(['selected' => null])

{{-- Radio chips: native keyboard support and form submission; mood-picker.js lets a picked mood be cleared. --}}
<fieldset data-mood-picker {{ $attributes }}>
    <legend class="mb-3 text-sm font-semibold">How are you feeling?</legend>
    <div class="grid grid-cols-3 gap-2">
        @foreach (\App\Enums\Mood::cases() as $mood)
            <label class="mood-option">
                <input
                    type="radio"
                    name="mood"
                    value="{{ $mood->value }}"
                    data-label="{{ $mood->emoji() }} {{ $mood->label() }}"
                    class="sr-only"
                    @checked($selected === $mood->value)
                />
                <span class="text-2xl leading-none" aria-hidden="true">{{ $mood->emoji() }}</span>
                {{ $mood->label() }}
            </label>
        @endforeach
    </div>
</fieldset>
