import { motionAllowed } from './motion.js';

const KEY = 'theme';
const BAR = { light: '#ffffff', dark: '#101828' };

const isPinned = (theme) => theme === 'light' || theme === 'dark';

/** 'light', 'dark', or 'device' when nothing was chosen. */
export function currentTheme() {
    return document.documentElement.dataset.theme ?? 'device';
}

function apply(theme) {
    const pinned = isPinned(theme);

    if (pinned) {
        document.documentElement.dataset.theme = theme;
    } else {
        delete document.documentElement.dataset.theme;
    }
    document.querySelector('meta[name="color-scheme"]').content = pinned ? theme : 'light dark';
    document.querySelectorAll('meta[name="theme-color"]').forEach((meta) => {
        meta.content = pinned ? BAR[theme] : meta.dataset.default;
    });
    document.querySelectorAll('[data-theme-option]').forEach((input) => (input.checked = input.value === currentTheme()));
}

export function chooseTheme(theme) {
    try {
        if (isPinned(theme)) {
            localStorage.setItem(KEY, theme);
        } else {
            localStorage.removeItem(KEY);
        }
    } catch {
        // Blocked storage: the choice lasts for this page only.
    }

    apply(theme);
}

/** The new theme spreads out from the switch that chose it. */
function wipe(from, update) {
    if (typeof document.startViewTransition !== 'function' || !motionAllowed()) {
        update();
        return;
    }

    const box = from.getBoundingClientRect();
    const [x, y] = [box.x + box.width / 2, box.y + box.height / 2];
    const root = document.documentElement;
    root.style.setProperty('--wipe-x', `${x}px`);
    root.style.setProperty('--wipe-y', `${y}px`);
    root.style.setProperty('--wipe-r', `${Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y))}px`);
    root.toggleAttribute('data-wipe', true);
    const { ready, finished } = document.startViewTransition(update);
    ready.catch((error) => console.debug('Theme animation skipped:', error));
    finished.finally(() => root.removeAttribute('data-wipe'));
}

export function initTheme() {
    apply(currentTheme());
    document.addEventListener('change', ({ target }) => target.matches('[data-theme-option]') && wipe(target.closest('label'), () => chooseTheme(target.value)));
    // Follow a change made in another tab.
    window.addEventListener('storage', ({ key, newValue }) => key === KEY && apply(newValue));
}
