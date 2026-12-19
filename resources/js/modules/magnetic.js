const PULL = 0.2;
const LIMIT = 8;

const clamp = (value) => Math.max(-LIMIT, Math.min(LIMIT, value));

/** [data-magnetic] areas draw their button a few pixels towards a nearby mouse. */
export function initMagnetic() {
    const suits = window.matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)');

    document.querySelectorAll('[data-magnetic]').forEach((area) => {
        // Measured from the area, which stays put while the button moves.
        area.addEventListener('pointermove', (event) => {
            if (!suits.matches || event.pointerType !== 'mouse') return;

            const box = area.getBoundingClientRect();
            area.style.setProperty('--pull-x', `${clamp((event.clientX - box.x - box.width / 2) * PULL)}px`);
            area.style.setProperty('--pull-y', `${clamp((event.clientY - box.y - box.height / 2) * PULL)}px`);
        });
        area.addEventListener('pointerleave', () => {
            area.style.removeProperty('--pull-x');
            area.style.removeProperty('--pull-y');
        });
    });
}
