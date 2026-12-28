/** The Mood, Tags and Privacy buttons under an entry say what was picked in their sheets. */
function setupOption(form, button) {
    const label = button.querySelector('[data-option-label]');
    const icon = button.querySelector('[data-option-icon]');
    const kind = button.dataset.option;

    const picked = () => {
        const field = form.elements.namedItem(kind);
        if (kind === 'tags') return field.value;

        const checked = [...field].find((input) => input.checked);
        // Private is where every entry starts, so it isn't shown as a choice.
        return checked && checked.value !== 'private' ? checked.dataset.label : '';
    };

    const show = () => {
        const text = picked();
        label.textContent = text || label.dataset.empty;
        button.toggleAttribute('data-set', text !== '');
        icon?.toggleAttribute('hidden', text !== '');
    };

    form.addEventListener('change', ({ target }) => {
        if (target.name !== kind) return;
        show();
        // One tap answers the question; arrow keys move between answers, so they keep the sheet open.
        if (kind === 'mood' && target.checked && !target.matches(':focus-visible')) target.closest('[popover]')?.hidePopover?.();
    });
    form.addEventListener('entry-form:reset', show);
    show();
}

export function initEntryOptions() {
    document.querySelectorAll('form[data-composer]').forEach((form) => {
        form.querySelectorAll('[data-option]').forEach((button) => setupOption(form, button));
    });
}
