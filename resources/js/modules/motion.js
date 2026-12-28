/** Every scripted effect asks first; the change itself always happens, with or without motion. */
export const motionAllowed = () => !window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

const canAnimate = (element) => typeof element.animate === 'function' && motionAllowed();

/** The number an element shows, or is rolling towards. */
export const numberIn = (element) => Number((element.dataset?.value ?? element.textContent).toString().replace(/\D/g, ''));

/** Rolls each digit that changes, up for more and down for less, like an odometer. */
export function roll(element, next) {
    // Already on its way there, for instance when the server confirms a like.
    if (element.dataset?.value === String(next)) return;

    const from = numberIn(element);
    if (from === next || !canAnimate(element)) {
        element.textContent = next;
        return;
    }

    const up = next > from;
    const digits = String(next);
    const before = String(from).padStart(digits.length, ' ').slice(-digits.length);
    element.dataset.value = next;

    const columns = [...digits].map((digit, i) => {
        const column = document.createElement('span');
        column.className = 'odometer-digit';
        column.textContent = digit;
        if (before[i] === digit) return column;

        const old = document.createElement('span');
        old.className = 'odometer-old';
        old.setAttribute('aria-hidden', 'true');
        old.textContent = before[i];
        const shown = document.createElement('span');
        shown.textContent = digit;
        column.replaceChildren(old, shown);

        const timing = { duration: 420, delay: (digits.length - 1 - i) * 60, easing: 'cubic-bezier(0.2, 0.9, 0.3, 1)', fill: 'both' };
        old.animate({ translate: ['0 0', up ? '0 -110%' : '0 110%'] }, timing);
        column.rolling = shown.animate({ translate: [up ? '0 110%' : '0 -110%', '0 0'] }, timing).finished;
        return column;
    });
    element.replaceChildren(...columns);

    Promise.allSettled(columns.map(({ rolling }) => rolling)).then(() => {
        // A newer roll has already taken over.
        if (element.dataset.value !== String(next)) return;
        element.textContent = next;
        delete element.dataset.value;
    });
}

const GLYPHS = 'abcdefghijklmnopqrstuvwxyz';

/** Settles into new words from left to right, as if they were being decoded. */
export function decode(element, text) {
    if (!canAnimate(element)) {
        element.textContent = text;
        return;
    }

    const start = performance.now();
    const duration = 380;
    element.decoding = text;

    const frame = (now) => {
        if (element.decoding !== text) return;

        const settled = Math.floor((Math.min(1, (now - start) / duration)) * text.length);
        element.textContent = text.slice(0, settled) + text.slice(settled).replace(/\p{L}/gu, () => GLYPHS[Math.floor(Math.random() * GLYPHS.length)]);
        if (settled < text.length) requestAnimationFrame(frame);
    };
    requestAnimationFrame(frame);
}

/** Closes the gap an element leaves, then takes it out. */
export async function collapse(element) {
    if (canAnimate(element)) {
        const { height } = element.getBoundingClientRect();
        const { marginTop, marginBottom } = getComputedStyle(element);
        element.style.overflow = 'clip';
        await element.animate(
            [
                { height: `${height}px`, marginTop, marginBottom, opacity: 1 },
                { height: `${height}px`, marginTop, marginBottom, opacity: 0, offset: 0.35 },
                { height: '0px', marginTop: '0px', marginBottom: '0px', opacity: 0 },
            ],
            { duration: 320, easing: 'cubic-bezier(0.4, 0, 0.2, 1)' },
        ).finished;
    }

    element.remove();
}

const PEEK = 10;
const GAP = 8;

/** How far each toast sits above the bottom one, newest first: a pile, or a list when spread. */
export function stackOffsets(heights, spread) {
    let offset = 0;

    return heights.map((height, i) => {
        const own = spread ? offset : Math.max(0, heights[0] + i * PEEK - height);
        offset += height + GAP;
        return own;
    });
}
