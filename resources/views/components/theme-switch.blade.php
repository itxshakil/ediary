@props(['id'])

<fieldset {{ $attributes->class(['segmented']) }}>
    <legend class="sr-only">Appearance</legend>
    @foreach (['light' => 'Light', 'dark' => 'Dark', 'device' => 'Device'] as $value => $label)
        <label>
            <input
                type="radio"
                name="{{ $id }}"
                value="{{ $value }}"
                data-theme-option
                class="sr-only"
                @checked($value === 'device')
            />
            <x-icon :name="$value" class="size-4" />
            {{ $label }}
        </label>
    @endforeach
</fieldset>
