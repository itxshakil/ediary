import { track } from './analytics';
import { clearDraft, hasDraft, readDraft, saveDraft, saveEdit, settleSaved, takeEdit } from './draft';
import { offlineStore } from './offline-store';
import { takeShared } from './share-target';
import { toast } from './toast';
import { currentWriter } from './writer';

function autoResize(textarea) {
    textarea.style.height = 'auto';
    textarea.style.height = `${Math.max(textarea.scrollHeight, 120)}px`;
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

    entry.addEventListener('input', () => {
        if (!editing) saveDraft('entry', entry.value);
        dirty = entry.value.trim() !== '';
        autoResize(entry);
    });
    title?.addEventListener('input', () => !editing && saveDraft('title', title.value));

    if (!editing && !entry.value) {
        entry.value = readDraft('entry');
        // A prompt in the address may fill the title, but not over the title of text that was kept.
        if (title && (hasDraft() || !title.value)) title.value = readDraft('title') || title.value;
    }
    if (!editing && !guest) addShared(title, entry);
    // Let the form's own listeners (counters, sizing) see restored or server-filled text.
    entry.dispatchEvent(new Event('input'));
    // The saved text of an entry being edited isn't an unsaved change.
    if (editing) dirty = restoreEdit(form, title, entry);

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
                saveEdit(form.action, { title: title.value, entry: entry.value });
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
                allow_comments: fields.allow_comments ?? null,
            });
        } catch (error) {
            console.error('Failed to save offline:', error);
            toast({ type: 'error', title: 'Could not save offline', message: 'Your text is still in the form. Please try again.' });
            return;
        }

        // reset() also clears the browser's "user edited" state, so the emptied required field isn't
        // flagged :user-invalid; then clear values the server pre-filled (old input) as defaults.
        form.reset();
        form.querySelectorAll('input[type="text"], textarea').forEach((field) => (field.value = ''));
        autoResize(entry);
        dirty = false;
        clearDraft();
        form.dispatchEvent(new CustomEvent('entry-form:reset'));
    });
}

/** Puts back changes that were sent but never saved; says whether there were any. */
function restoreEdit(form, title, entry) {
    const edit = takeEdit(form.action);
    if (!edit || (edit.entry === entry.value && edit.title === title.value)) return false;

    title.value = edit.title;
    entry.value = edit.entry;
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
