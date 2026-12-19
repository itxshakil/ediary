// The unsaved new entry, kept in this browser so a reload or a sign-up in between doesn't lose it.
const KEYS = { title: 'diary_draft_title', entry: 'diary_draft_entry' };

export function readDraft(field) {
    try {
        return localStorage.getItem(KEYS[field]) ?? '';
    } catch {
        return '';
    }
}

export function saveDraft(field, value) {
    try {
        if (value === '') {
            localStorage.removeItem(KEYS[field]);
        } else {
            localStorage.setItem(KEYS[field], value);
        }
    } catch {
        // Private mode or blocked storage: drafts are a convenience, so carry on without them.
    }
}

export const hasDraft = () => readDraft('entry').trim() !== '';

export const clearDraft = () => Object.keys(KEYS).forEach((field) => saveDraft(field, ''));
