// A page that never arrives (stopped, or a dropped connection) must not leave the form locked.
const GIVE_UP_AFTER = 10_000;

/** aria-busy turns an <x-button> into a round progress indicator (see app.css). */
export function setBusy(button, busy) {
    clearTimeout(button.busyTimer);

    if (!busy) {
        button.removeAttribute('aria-busy');
        return;
    }

    button.setAttribute('aria-busy', 'true');
    button.busyTimer = setTimeout(() => setBusy(button, false), GIVE_UP_AFTER);
}

/** Forms with data-busy-submit show progress on their submit button and ignore a second submit. */
export function initBusyForms() {
    // On the document, so a form's own handlers have already decided whether to cancel (offline saving).
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || !form.matches('[data-busy-submit]')) return;

        const button = event.submitter ?? form.querySelector('[type="submit"]');
        if (button.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }

        setBusy(button, true);
    });

    // Going Back can restore the page exactly as it was left, spinner included.
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('[data-busy-submit] [aria-busy="true"]').forEach((button) => setBusy(button, false));
    });
}
