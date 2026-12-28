export const countWords = (text) => text.match(/\S+/g)?.length ?? 0;

/** Everything outside the form that could be reached by keyboard or screen reader, except messages. */
function surroundings(form) {
    const others = [];
    for (let node = form; node !== document.body; node = node.parentElement) {
        others.push(...[...node.parentElement.children].filter((sibling) => sibling !== node && sibling.id !== 'toasts' && !sibling.inert));
    }
    return others;
}

function setupFocusMode(form) {
    const entry = form.elements.namedItem('entry');
    const words = form.querySelector('[data-word-count]');
    const toggle = form.querySelector('[data-focus-toggle]');
    let hidden = [];
    let watcher = null;

    const count = () => {
        const total = countWords(entry.value);
        words.textContent = `${total.toLocaleString()} ${total === 1 ? 'word' : 'words'}`;
    };

    const leave = () => {
        if (!form.hasAttribute('data-focus')) return;
        form.removeAttribute('data-focus');
        document.documentElement.classList.remove('is-focused');
        hidden.forEach((element) => (element.inert = false));
        watcher?.destroy();
        watcher = null;
        entry.focus();
        entry.dispatchEvent(new Event('input'));
    };

    const enter = () => {
        hidden = surroundings(form);
        hidden.forEach((element) => (element.inert = true));
        form.toggleAttribute('data-open', true);
        form.toggleAttribute('data-focus', true);
        document.documentElement.classList.add('is-focused');
        count();
        // Esc, and the back gesture on Android.
        if ('CloseWatcher' in window) {
            watcher = new CloseWatcher();
            watcher.addEventListener('close', leave);
        }
        entry.focus();
        entry.dispatchEvent(new Event('input'));
    };

    toggle.addEventListener('click', enter);
    form.querySelector('[data-focus-leave]').addEventListener('click', leave);
    entry.addEventListener('input', () => form.hasAttribute('data-focus') && count());
    form.addEventListener('keydown', ({ key }) => key === 'Escape' && !watcher && !form.querySelector(':popover-open') && leave());
    // A saved offline entry leaves an empty form behind.
    form.addEventListener('entry-form:reset', leave);
}

export function initFocusMode() {
    document.querySelectorAll('form[data-composer]').forEach(setupFocusMode);
}
