import { stackOffsets } from './motion.js';

const TYPES = ['success', 'error', 'warning', 'info'];
const MAX_VISIBLE = 3;
const DURATION = { success: 4000, info: 5000, warning: 7000, error: 8000 };

function dismiss(toast) {
    if (toast.classList.contains('toast--leaving')) {
        return;
    }

    clearTimeout(toast.dismissTimer);
    toast.classList.add('toast--leaving');

    arrange();
    setTimeout(() => toast.remove(), 250);
}

const region = () => document.getElementById('toasts');
const showing = () => [...region().querySelectorAll('[data-toast]:not(.toast--leaving)')];

/** Newest in front, the rest peeking out behind it until someone points at, focuses or taps the pile. */
function arrange() {
    const newestFirst = showing().reverse();
    const spread = region().hasAttribute('data-spread');
    const offsets = stackOffsets(newestFirst.map((element) => element.offsetHeight), spread);

    newestFirst.forEach((element, i) => {
        element.style.setProperty('--offset', `${offsets[i]}px`);
        element.style.setProperty('--depth', spread ? 0 : i);
        element.style.zIndex = String(newestFirst.length - i);
    });
}

const pause = (toast) => clearTimeout(toast.dismissTimer);

function start(toast) {
    pause(toast);
    toast.dismissTimer = setTimeout(() => dismiss(toast), DURATION[toast.dataset.toastType] ?? DURATION.info);
}

function schedule(toast) {
    toast.querySelector('[data-toast-close]').addEventListener('click', () => dismiss(toast));
    if (!region().hasAttribute('data-spread')) start(toast);
}

/** Spread, the pile can be read in peace: nothing leaves until it closes again. */
function setSpread(spread) {
    region().toggleAttribute('data-spread', spread);
    showing().forEach(spread ? pause : start);
    arrange();
}

export function toast({ type = 'info', title = '', message = '' } = {}) {
    const list = document.getElementById('toasts');
    const template = document.getElementById('toast-template');

    if (!list || !template) {
        console.info(`[${type}] ${title} ${message}`.trim());
        return;
    }

    const safeType = TYPES.includes(type) ? type : 'info';
    const element = template.content.firstElementChild.cloneNode(true);

    element.dataset.toastType = safeType;
    element.setAttribute('role', safeType === 'error' ? 'alert' : 'status');

    const titleEl = element.querySelector('[data-toast-title]');
    titleEl.textContent = title;
    titleEl.hidden = !title;
    element.querySelector('[data-toast-message]').textContent = message;

    list.append(element);
    schedule(element);

    const visible = showing();
    visible.slice(0, Math.max(0, visible.length - MAX_VISIBLE)).forEach(dismiss);
    arrange();

    return element;
}

export function initToasts() {
    // Inline Blade scripts reach toasts through window.toast.
    window.toast = toast;
    const list = region();
    if (!list) return;

    list.querySelectorAll('[data-toast]').forEach(schedule);
    arrange();
    list.addEventListener('pointerenter', ({ pointerType }) => pointerType === 'mouse' && setSpread(true));
    list.addEventListener('pointerleave', ({ pointerType }) => pointerType === 'mouse' && setSpread(false));
    list.addEventListener('focusin', () => setSpread(true));
    list.addEventListener('focusout', ({ relatedTarget }) => !list.contains(relatedTarget) && setSpread(false));
    document.addEventListener('pointerdown', ({ target, pointerType }) => pointerType !== 'mouse' && showing().length > 0 && setSpread(list.contains(target)));
}
