// Who last signed in on this browser. The offline page is the same for everyone, so it needs this to
// keep an entry for the right person.
const KEY = 'diary_last_writer';

/** The signed-in person's id, or undefined for a guest. */
export function currentWriter() {
    const { signedIn, offlinePage } = document.body?.dataset ?? {};
    if (signedIn !== undefined || offlinePage === undefined) return signedIn;

    try {
        return localStorage.getItem(KEY) ?? undefined;
    } catch {
        return undefined;
    }
}

export function rememberWriter() {
    const writer = document.body.dataset.signedIn;
    if (writer === undefined) return;

    try {
        localStorage.setItem(KEY, writer);
    } catch {
        // Blocked storage also means nothing can be kept offline.
    }
}

export function forgetWriter() {
    try {
        localStorage.removeItem(KEY);
    } catch {
        // Nothing was stored.
    }
}
