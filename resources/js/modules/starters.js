import { typeInto } from './caret.js';

/** Puts a starter after what is there already; "|" in it marks where writing begins. */
export function placeStarter(value, template) {
    const before = value.trimEnd();
    const lead = before === '' ? '' : `${before}\n\n`;
    return { value: lead + template.replace('|', ''), caret: lead.length + template.indexOf('|') };
}

/** [data-starter] buttons give an entry a shape to fill in. */
export function initStarters() {
    document.querySelectorAll('[data-starter]').forEach((button) =>
        button.addEventListener('click', () => {
            const form = button.closest('form');
            const entry = form.elements.namedItem('entry');
            const title = form.elements.namedItem('title');
            const kept = entry.value.trimEnd().length;
            const { value, caret } = placeStarter(entry.value, button.dataset.starter);

            button.closest('[popover]')?.hidePopover?.();
            if (title && title.value.trim() === '') {
                title.value = button.dataset.starterTitle;
                title.dispatchEvent(new Event('input'));
            }
            typeInto(entry, kept, entry.value.length, value.slice(kept));
            entry.setSelectionRange(caret, caret);
        }),
    );
}
