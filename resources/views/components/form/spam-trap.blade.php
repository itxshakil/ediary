{{-- A field only bots fill in; see App\Http\Middleware\SpamTrap. Kept away from keyboards, screen readers and password managers. --}}
<div class="sr-only" inert aria-hidden="true">
    <label for="website">Leave this empty</label>
    <input
        id="website"
        type="text"
        name="{{ \App\Http\Middleware\SpamTrap::FIELD }}"
        tabindex="-1"
        autocomplete="off"
        data-1p-ignore
        data-bwignore
        data-lpignore="true"
    />
</div>
