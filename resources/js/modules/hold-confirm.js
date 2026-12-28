export const HOLD_MS = 1200;
/** Anything shorter is a click, which opens the dialog instead. */
export const CLICK_MS = 300;

/**
 * A button with data-hold-confirm="<form id>" submits that form after being held by pointer, Space
 * or Enter. A plain click, which is also what assistive technology sends, opens the dialog named
 * by data-hold-dialog. The timer lives here, not in the CSS fill, so reduced motion can't shorten it.
 */
export function setupHoldConfirm(button) {
    const form = document.getElementById(button.dataset.holdConfirm);
    const dialog = document.getElementById(button.dataset.holdDialog);
    const status = document.getElementById(button.dataset.holdStatus);
    let timer = null;
    let startedAt = 0;
    let ignoreClick = false;

    button.style.setProperty('--hold', `${HOLD_MS}ms`);

    const start = () => {
        if (timer) return;
        startedAt = performance.now();
        status.textContent = '';
        button.classList.add('is-holding');
        timer = setTimeout(() => {
            timer = null;
            ignoreClick = true;
            button.classList.add('is-confirmed');
            status.textContent = 'Deleting…';
            form.requestSubmit();
        }, HOLD_MS);
    };

    /** Stops a hold in progress; says whether it was too short to have been meant as one. */
    const stop = () => {
        if (!timer) return false;
        clearTimeout(timer);
        timer = null;
        button.classList.remove('is-holding');

        const wasClick = performance.now() - startedAt < CLICK_MS;
        if (!wasClick) status.textContent = 'Nothing was deleted. Keep holding until the button fills.';
        return wasClick;
    };

    button.addEventListener('pointerdown', (event) => {
        if (event.button !== 0) return;
        ignoreClick = false;
        start();
    });
    button.addEventListener('pointerup', () => {
        if (timer) ignoreClick = !stop();
    });
    ['pointerleave', 'pointercancel', 'blur'].forEach((type) => button.addEventListener(type, stop));
    // Long-pressing on a touch screen would otherwise open the context menu.
    button.addEventListener('contextmenu', (event) => event.preventDefault());

    const isHoldKey = (event) => event.key === ' ' || event.key === 'Enter';
    button.addEventListener('keydown', (event) => {
        if (!isHoldKey(event)) return;
        event.preventDefault();
        if (!event.repeat) start();
    });
    button.addEventListener('keyup', (event) => {
        if (!isHoldKey(event)) return;
        event.preventDefault();
        if (stop()) dialog.showModal();
    });

    button.addEventListener('click', () => {
        if (!ignoreClick) dialog.showModal();
        ignoreClick = false;
    });

    dialog.querySelector('[data-dialog-close]').addEventListener('click', () => dialog.close());

    // Back can restore the page with the button still full.
    window.addEventListener('pageshow', () => {
        button.classList.remove('is-holding', 'is-confirmed');
        status.textContent = '';
    });
}

export function initHoldConfirm() {
    document.querySelectorAll('[data-hold-confirm]').forEach((button) => {
        setupHoldConfirm(button);
        // Swap the no-JS steps for the hold button.
        document.querySelectorAll('[data-hold-fallback]').forEach((element) => (element.hidden = true));
        button.closest('[data-hold-panel]').hidden = false;
    });
}
