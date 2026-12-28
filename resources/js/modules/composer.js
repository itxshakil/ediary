/** data-composer="compact" starts as one line and opens for writing; empty, it closes again when left. */
function setupCompact(form) {
    const isEmpty = () => ['title', 'entry'].every((name) => form.elements.namedItem(name).value.trim() === '');
    const open = () => form.toggleAttribute('data-open', true);

    form.addEventListener('focusin', open);
    // A kept draft or shared text shows up after the page has loaded.
    form.addEventListener('input', open);
    if (!isEmpty()) open();

    document.addEventListener('pointerdown', ({ target }) => {
        if (!form.contains(target) && isEmpty()) form.removeAttribute('data-open');
    });
}

/** --keyboard keeps the Save bar above an on-screen keyboard that covers the page (iOS). */
function followKeyboard() {
    const { visualViewport: view } = window;
    if (!view) return;

    const update = () => {
        const covered = Math.max(0, window.innerHeight - view.height - view.offsetTop);
        document.documentElement.style.setProperty('--keyboard', `${Math.round(covered)}px`);
    };
    view.addEventListener('resize', update);
    view.addEventListener('scroll', update);
}

export function initComposers() {
    document.querySelectorAll('form[data-composer="compact"]').forEach(setupCompact);
    if (document.querySelector('form[data-composer]')) followKeyboard();
}
