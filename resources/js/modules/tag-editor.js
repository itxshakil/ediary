/** Runs a DOM change as a transition of just this element where supported, or plainly elsewhere. */
export function transitionWithin(element, update) {
    if (typeof element.startViewTransition !== 'function' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        update();
        return;
    }

    // A quick second change skips the first animation; the DOM update itself always happens.
    const { ready, finished } = element.startViewTransition(update);
    Promise.all([ready, finished]).catch((error) => console.debug('Tag animation skipped:', error));
}

const REMOVE_ICON =
    '<svg aria-hidden="true" class="size-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>';

/** The new-entry form's tag chips; the hidden field carries them to the server. */
function setupTagEditor(editor) {
    const form = editor.closest('form');
    const list = editor.querySelector('[data-tag-list]');
    const input = editor.querySelector('[data-tag-input]');
    const field = editor.querySelector('[data-tag-field]');
    const saved = field.value;
    const chips = new Map();
    let loaded = false;

    const sync = () => {
        field.value = [...chips.keys()].join(', ');
        field.dispatchEvent(new Event('change', { bubbles: true }));
    };

    const remove = (tag) => {
        const chip = chips.get(tag);
        chips.delete(tag);
        sync();
        transitionWithin(list, () => chip.remove());
        input.focus();
    };

    const createChip = (tag) => {
        const chip = document.createElement('span');
        chip.className = 'chip-tag';
        chip.textContent = `#${tag}`;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = '-mr-1 grid size-5 place-items-center rounded-full hover:bg-primary-500/20';
        button.setAttribute('aria-label', `Remove tag ${tag}`);
        button.innerHTML = REMOVE_ICON;
        button.addEventListener('click', () => remove(tag));

        chip.append(button);
        return chip;
    };

    const add = (raw) => {
        const tag = raw.trim().toLowerCase().replace(/\s+/g, '-');
        input.value = '';
        if (!tag || chips.has(tag)) return;

        const chip = createChip(tag);
        chips.set(tag, chip);
        sync();
        // The tags an entry already has are simply there.
        if (loaded) {
            transitionWithin(list, () => list.append(chip));
        } else {
            list.append(chip);
        }
    };

    input.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ',') return;
        event.preventDefault();
        add(input.value);
    });
    // A tag typed but not entered still counts.
    input.addEventListener('blur', () => add(input.value));
    editor.querySelectorAll('[data-tag]').forEach((button) => button.addEventListener('click', () => add(button.dataset.tag)));
    form.addEventListener('entry-form:reset', () => {
        chips.clear();
        list.replaceChildren();
        sync();
    });

    // The plain field works without this script; from here on the chips fill it.
    field.type = 'hidden';
    editor.querySelector('[data-tag-ui]').hidden = false;
    editor.querySelector('[data-tag-label]').htmlFor = input.id;
    saved.split(',').forEach(add);
    loaded = true;
}

export function initTagEditors() {
    document.querySelectorAll('[data-tag-editor]').forEach(setupTagEditor);
}
