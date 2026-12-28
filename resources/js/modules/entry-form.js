import { track } from './analytics';
import { followCaret } from './caret';
import { clearDraft, hasDraft, readDraft, saveDraft, saveEdit, settleSaved, takeEdit } from './draft';
import { offlineStore } from './offline-store';
import { takeShared } from './share-target';
import { toast } from './toast';
import { currentWriter } from './writer';

// Most browsers grow the field by themselves (field-sizing in app.css).
const growsByItself = () => CSS.supports('field-sizing', 'content');

function autoResize(textarea) {
    if (growsByItself()) return;

    // Measuring shrinks the page for a moment, which would throw the scroll position away.
    const { scrollX, scrollY } = window;
    textarea.style.height = 'auto';
    textarea.style.height = `${textarea.scrollHeight}px`;
    window.scrollTo(scrollX, scrollY);
}

/** What belongs to an entry besides its text. */
const EXTRAS = ['mood', 'tags', 'privacy', 'written_on'];

const valueOf = (form, name) => form.elements.namedItem(name)?.value ?? '';

function fill(form, fields) {
    EXTRAS.forEach((name) => {
        const field = form.elements.namedItem(name);
        // Works for a group of radios as well.
        if (field && fields[name]) field.value = fields[name];
    });
}

/**
 * Behaviour shared by every <form data-entry-form>: draft autosave, offline saving,
 * Ctrl/Cmd+Enter to submit and a growing entry field. Forms react to `entry-form:reset`
 * for their own extra UI (tags, counters).
 *
 * data-entry-form="edit" changes an existing entry: it keeps the editing comforts but never
 * touches the new-entry draft, and offline it asks to reconnect (edits can't be queued).
 *
 * data-entry-form="guest" is for writing before signing up: submitting goes to the sign-up page and
 * the text waits in the draft, which the new-entry form picks up afterwards.
 *
 * data-entry-form="offline" is on the page shown without a connection: it never sends anything itself.
 */
function setupEntryForm(form) {
    const title = form.elements.namedItem('title');
    const entry = form.elements.namedItem('entry');
    const offlineNote = form.querySelector('[data-offline-note]');
    const editing = form.dataset.entryForm === 'edit';
    const guest = form.dataset.entryForm === 'guest';
    const offlinePage = form.dataset.entryForm === 'offline';
    let dirty = false;
    const draft = setupDraftNote(form, () => empty(form, entry));

    entry.addEventListener('input', () => {
        if (!editing) saveDraft('entry', entry.value);
        dirty = entry.value.trim() !== '';
        autoResize(entry);
        if (!editing) draft.changed();
    });
    if (!editing) form.addEventListener('change', ({ target }) => EXTRAS.includes(target.name) && saveDraft(target.name, valueOf(form, target.name)));
    title?.addEventListener('input', () => !editing && saveDraft('title', title.value));

    if (!editing && !entry.value) {
        entry.value = readDraft('entry');
        if (hasDraft()) {
            fill(form, Object.fromEntries(EXTRAS.map((name) => [name, readDraft(name)])));
            draft.restored();
        }
        // A prompt in the address may fill the title, but not over the title of text that was kept.
        if (title && (hasDraft() || !title.value)) title.value = readDraft('title') || title.value;
    }
    if (!editing && !guest) addShared(title, entry);
    // Let the form's own listeners (counters, sizing) see restored or server-filled text.
    entry.dispatchEvent(new Event('input'));
    // The saved text of an entry being edited isn't an unsaved change.
    if (editing) dirty = restoreEdit(form, title, entry);

    followCaret(form, entry);
    if (form.hasAttribute('data-continue')) continueAtEnd(entry);

    entry.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    const syncOfflineNote = () => offlineNote?.classList.toggle('hidden', navigator.onLine);
    window.addEventListener('online', syncOfflineNote);
    window.addEventListener('offline', syncOfflineNote);
    syncOfflineNote();

    if (form.hasAttribute('data-warn-unsaved')) {
        window.addEventListener('beforeunload', (event) => {
            if (dirty) event.preventDefault();
        });
    }

    if (guest) {
        form.addEventListener('submit', (event) => submitAsGuest(event, title, entry));
        return;
    }

    form.addEventListener('submit', async (event) => {
        if (navigator.onLine && !offlinePage) {
            dirty = false;
            // Kept until the server confirms (settleSaved): the session may have ended meanwhile.
            if (editing) {
                saveEdit(form.action, { title: title.value, entry: entry.value, ...Object.fromEntries(EXTRAS.map((name) => [name, valueOf(form, name)])) });
            } else {
                saveDraft('title', title.value);
                saveDraft('entry', entry.value);
            }
            return;
        }

        event.preventDefault();
        if (editing) {
            toast({ type: 'error', title: "You're offline", message: 'Reconnect to save your changes. Your edits are still in the form.' });
            return;
        }

        if (offlinePage && currentWriter() === undefined) {
            toast({ type: 'info', title: 'Saved on this device', message: 'Log in when you are back online to add it to your diary.' });
            return;
        }

        const fields = Object.fromEntries(new FormData(form));

        try {
            await offlineStore.save({
                title: fields.title || null,
                entry: fields.entry.trim(),
                mood: fields.mood || null,
                tags: fields.tags ?? '',
                privacy: fields.privacy || null,
                written_on: fields.written_on || null,
                allow_comments: fields.allow_comments ?? null,
            });
        } catch (error) {
            console.error('Failed to save offline:', error);
            toast({ type: 'error', title: 'Could not save offline', message: 'Your text is still in the form. Please try again.' });
            return;
        }

        empty(form, entry);
        dirty = false;
        clearDraft();
    });
}

/** "Add to today's entry" opens it with a fresh paragraph ready. */
function continueAtEnd(entry) {
    entry.value = `${entry.value.trimEnd()}\n\n`;
    autoResize(entry);
    entry.focus({ preventScroll: true });
    entry.setSelectionRange(entry.value.length, entry.value.length);
    // Brings the end into view without counting as a change.
    entry.dispatchEvent(new KeyboardEvent('keyup', { key: 'End' }));
}

function empty(form, entry) {
    // reset() also clears the browser's "user edited" state, so the emptied required field isn't
    // flagged :user-invalid; then clear values the server pre-filled (old input) as defaults.
    form.reset();
    form.querySelectorAll('input:is([type="text"], [type="date"]), textarea').forEach((field) => (field.value = ''));
    autoResize(entry);
    form.dispatchEvent(new CustomEvent('entry-form:reset'));
}

const SETTLED = 600;

/** Says quietly that the text is safe, and offers a clean page when an earlier draft came back. */
function setupDraftNote(form, clear) {
    const status = form.querySelector('[data-draft-status]');
    const button = form.querySelector('[data-draft-clear]');
    let timer = null;
    let cameBack = false;

    form.querySelector('[data-draft-delete]')?.addEventListener('click', () => {
        document.getElementById('clear-draft').hidePopover();
        clearDraft();
        clear();
        status.textContent = '';
        button.hidden = true;
        form.elements.namedItem('entry').focus();
    });

    return {
        restored: () => {
            cameBack = true;
            status.textContent = 'Your draft is back';
            button.hidden = false;
        },
        changed: () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                if (cameBack) cameBack = false;
                else if (hasDraft()) status.textContent = 'Saved on this device';
            }, SETTLED);
        },
    };
}

/** Puts back changes that were sent but never saved; says whether there were any. */
function restoreEdit(form, title, entry) {
    const edit = takeEdit(form.action);
    if (!edit || (edit.entry === entry.value && edit.title === title.value)) return false;

    title.value = edit.title;
    entry.value = edit.entry;
    fill(form, edit);
    autoResize(entry);
    toast({ type: 'info', title: 'Your changes are back', message: "They weren't saved last time. Save them now to keep them." });

    return true;
}

/** Text sent from another app joins whatever is already in the form. */
async function addShared(title, entry) {
    const shared = await takeShared();
    if (!shared) return;

    const titleTaken = title?.value && title.value !== shared.title;
    if (title && !titleTaken) {
        title.value = shared.title;
        title.dispatchEvent(new Event('input'));
    }
    entry.value = [entry.value, titleTaken ? shared.title : '', shared.entry].filter(Boolean).join('\n\n');
    entry.dispatchEvent(new Event('input'));
}

function submitAsGuest(event, title, entry) {
    saveDraft('title', title.value);
    saveDraft('entry', entry.value);

    if (readDraft('entry') !== entry.value) {
        event.preventDefault();
        toast({ type: 'error', title: "This browser can't keep your text", message: 'Copy it somewhere safe before you sign up.' });
    } else if (!navigator.onLine) {
        event.preventDefault();
        toast({ type: 'info', title: "You're offline", message: 'Your entry is saved on this device. Sign up when you are back online.' });
    } else {
        track('guest_entry_saved');
    }
}

/** [data-draft-note] tells people on the sign-up page that what they wrote is still here. */
export function initDraftNotes() {
    if (hasDraft()) {
        document.querySelectorAll('[data-draft-note]').forEach((note) => (note.hidden = false));
    }
}

export function initEntryForms() {
    settleSaved();
    document.querySelectorAll('form[data-entry-form]').forEach(setupEntryForm);
}
