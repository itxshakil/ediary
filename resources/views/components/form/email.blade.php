@props(['label' => 'Email', 'value' => null])

<div>
    <x-form.label for="email">{{ $label }}</x-form.label>
    <input
        id="email"
        type="email"
        name="email"
        value="{{ old('email', $value) }}"
        required
        autocomplete="email"
        @error('email') aria-invalid="true" @enderror
        {{ $attributes->class(['field min-h-12']) }}
    />
    <x-form.error name="email" />
</div>
