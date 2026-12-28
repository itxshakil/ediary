const COPIED = ['boxSizing', 'borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth', 'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft', 'fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'letterSpacing', 'lineHeight', 'textTransform', 'wordSpacing', 'tabSize'];

let mirror = null;

/** Where the caret's line is on screen. Textareas don't say, so an invisible copy of the text is measured. */
function caretLine(textarea) {
    mirror ??= document.body.appendChild(Object.assign(document.createElement('div'), { ariaHidden: 'true' }));
    const style = getComputedStyle(textarea);
    COPIED.forEach((property) => (mirror.style[property] = style[property]));
    Object.assign(mirror.style, { position: 'fixed', top: '0', left: '-9999px', width: `${textarea.offsetWidth}px`, visibility: 'hidden', whiteSpace: 'pre-wrap', overflowWrap: 'break-word' });

    const marker = document.createElement('span');
    marker.textContent = '\u200b';
    mirror.replaceChildren(textarea.value.slice(0, textarea.selectionEnd), marker);

    const top = textarea.getBoundingClientRect().top + marker.offsetTop;
    return { top, bottom: top + marker.offsetHeight };
}

/** How far to scroll so the line fits the room, or sits in its middle. */
export function scrollNeeded(line, room, { centre = false } = {}) {
    if (centre) return (line.top + line.bottom) / 2 - (room.top + room.bottom) / 2;
    if (line.bottom > room.bottom) return line.bottom - room.bottom;
    if (line.top < room.top) return line.top - room.top;
    return 0;
}

const MARGIN = 12;

/** Keeps the line being written between the navbar and the buttons, or near the middle in focus mode. */
export function followCaret(form, textarea) {
    const bar = form.querySelector('.composer-bar');
    const nudge = form.querySelector('[data-nudge]');
    let scheduled = false;

    const follow = () => {
        scheduled = false;
        if (document.activeElement !== textarea) return;

        const focused = form.hasAttribute('data-focus');
        const top = focused ? 0 : (document.querySelector('.navbar-glass')?.getBoundingClientRect().bottom ?? 0) + MARGIN;
        const covered = nudge && !nudge.hidden ? nudge.offsetHeight : 0;
        const bottom = Math.min(window.innerHeight, bar.getBoundingClientRect().top - covered) - MARGIN;
        const distance = scrollNeeded(caretLine(textarea), { top, bottom }, { centre: focused });
        if (Math.abs(distance) >= 1) (focused ? form : window).scrollBy({ top: distance, behavior: 'instant' });
    };
    const schedule = () => {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(follow);
    };

    textarea.addEventListener('input', schedule);
    // Arrow keys move the line too; a tap already happened where the line is.
    textarea.addEventListener('keyup', ({ key }) => /^(Arrow|Page|Home|End)/.test(key) && schedule());
    window.visualViewport?.addEventListener('resize', schedule);
}

/** Types into the field as a person would, so Undo takes it back. */
export function typeInto(textarea, start, end, text) {
    textarea.focus();
    textarea.setSelectionRange(start, end);
    // Deprecated, but nothing else keeps the browser's undo history.
    if (document.execCommand?.('insertText', false, text)) return;

    textarea.setRangeText(text, start, end, 'end');
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
}
