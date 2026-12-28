import { currentWriter } from './writer.js';

// The unsaved new entry, kept in this browser so a reload, an expired session or a sign-up in between
// doesn't lose it. It belongs to whoever wrote it; what a guest wrote waits for their account.
const KEYS = {
    title: 'diary_draft_title',
    entry: 'diary_draft_entry',
    mood: 'diary_draft_mood',
    tags: 'diary_draft_tags',
    privacy: 'diary_draft_privacy',
    written_on: 'diary_draft_day',
};
const OWNER = 'diary_draft_owner';
/** Changes to an existing entry that were sent but not confirmed yet. */
const EDIT = 'diary_edit';

function read(key) {
    try {
        return localStorage.getItem(key);
    } catch {
        return null;
    }
}

function write(key, value) {
    try {
        if (value === undefined || value === '') {
            localStorage.removeItem(key);
        } else {
            localStorage.setItem(key, value);
        }
    } catch {
        // Private mode or blocked storage: drafts are a convenience, so carry on without them.
    }
}

const isMine = (owner) => owner === null || owner === undefined || owner === currentWriter();

export const readDraft = (field) => (isMine(read(OWNER)) ? (read(KEYS[field]) ?? '') : '');

export function saveDraft(field, value) {
    if (!isMine(read(OWNER))) clearNewEntry();
    write(OWNER, currentWriter());
    write(KEYS[field], value);
}

export const hasDraft = () => readDraft('entry').trim() !== '';

const clearNewEntry = () => [...Object.values(KEYS), OWNER].forEach((key) => write(key, ''));

export function clearDraft() {
    clearNewEntry();
    write(EDIT, '');
}

export const saveEdit = (url, fields) => write(EDIT, JSON.stringify({ url, owner: currentWriter(), fields }));

/** The unconfirmed changes to the entry at this URL, or null. They can be taken only once. */
export function takeEdit(url) {
    const edit = JSON.parse(read(EDIT) ?? 'null');
    if (edit?.url !== url || !isMine(edit.owner)) return null;

    write(EDIT, '');
    return edit.fields;
}

/** After a save the server marks the next page with data-entry-saved; only then is the kept text let go. */
export function settleSaved() {
    const saved = document.body.dataset.entrySaved;
    if (saved === 'new') clearNewEntry();
    if (saved === 'edit') write(EDIT, '');
}
