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

export function initTheme() {
    apply(currentTheme());
    document.addEventListener('change', ({ target }) => target.matches('[data-theme-option]') && chooseTheme(target.value));
    // Follow a change made in another tab.
    window.addEventListener('storage', ({ key, newValue }) => key === KEY && apply(newValue));
}
