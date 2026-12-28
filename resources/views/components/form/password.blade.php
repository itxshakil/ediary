@props(['id' => 'password', 'name' => 'password', 'label' => 'Password', 'autocomplete' => 'current-password'])

<div>
    <x-form.label :for="$id">{{ $label }}</x-form.label>
    <div class="relative">
        <input
            id="{{ $id }}"
            type="password"
            name="{{ $name }}"
            required
            autocomplete="{{ $autocomplete }}"
            @if ($autocomplete === 'new-password') minlength="8" placeholder="At least 8 characters" @endif
            @error($name) aria-invalid="true" @enderror
            {{ $attributes->class(['field min-h-12 pr-12']) }}
        />
        <x-form.password-toggle :for="$id" />
    </div>
    <x-form.error :name="$name" />
</div>
