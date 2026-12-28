/** The Mood, Tags and Privacy buttons under an entry say what was picked in their sheets. */
function setupOption(form, button) {
    const label = button.querySelector('[data-option-label]');
    const icon = button.querySelector('[data-option-icon]');
    const kind = button.dataset.option;

    const picked = () => {
        const field = form.elements.namedItem(kind);
        if (kind === 'tags') return field.value;
        if (kind === 'written_on') return field.value === '' || field.value === dayAgo(0) ? '' : shortDate(field.value);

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

/** A day in the reader's own calendar, as YYYY-MM-DD. */
function dayAgo(days) {
    const date = new Date();
    date.setDate(date.getDate() - days);
    return [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
}

/** With the year when it isn't this one, so a mistyped year shows. */
function shortDate(day) {
    const date = new Date(`${day}T12:00`);
    const year = date.getFullYear() === new Date().getFullYear() ? undefined : 'numeric';
    return date.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year });
}

function setupDay(form) {
    const field = form.elements.namedItem('written_on');
    if (!field) return;

    field.max = dayAgo(0);
    // The browser can't point at a refused day while its sheet is closed, and Save would seem to do nothing.
    field.addEventListener('invalid', () => field.closest('[popover]').showPopover?.());
    form.querySelectorAll('[data-day]').forEach((button) =>
        button.addEventListener('click', () => {
            field.value = button.dataset.day === '0' ? '' : dayAgo(Number(button.dataset.day));
            field.dispatchEvent(new Event('change', { bubbles: true }));
            button.closest('[popover]').hidePopover?.();
        }),
    );
}

export function initEntryOptions() {
    document.querySelectorAll('form[data-composer]').forEach((form) => {
        setupDay(form);
        form.querySelectorAll('[data-option]').forEach((button) => setupOption(form, button));
    });
}
