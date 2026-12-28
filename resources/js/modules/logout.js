import { clearDraft } from './draft.js';
import { stopPush } from './push.js';
import { SHARE_CACHE } from './share-target.js';
import { forgetWriter } from './writer.js';

// Cached pages, drafts and shared text can hold diary entries and the signed-in name, so they go
// before the next person picks up the device. The page clears Cache Storage itself: logout is a POST, which
// the service worker never sees.
const PRIVATE_CACHE_PREFIXES = ['ediary-pages-', SHARE_CACHE];

export async function clearCachedPages() {
    if (!('caches' in window)) {
        return;
    }

    const keys = await caches.keys();
    await Promise.all(keys.filter((key) => PRIVATE_CACHE_PREFIXES.some((prefix) => key.startsWith(prefix))).map((key) => caches.delete(key)));
}

const within = (ms, work) => Promise.race([work, new Promise((resolve) => setTimeout(resolve, ms))]);

// Logout must never hang on a slow or broken Cache Storage.
export const clearCachedPagesWithin = (ms) => within(ms, clearCachedPages().catch(() => {}));

/** Reminders are for the person who asked for them, not for whoever uses this browser next. */
export const stopPushWithin = (ms) => within(ms, stopPush().catch((error) => console.warn('Could not stop reminders:', error)));

export function initLogoutForms() {
    document.addEventListener('submit', (event) => {
        const form = event.target.closest?.('form[data-logout]');
        if (!form) {
            return;
        }

        event.preventDefault();
        clearDraft();
        forgetWriter();
        // form.submit() skips the submit event, so this doesn't loop.
        Promise.all([clearCachedPagesWithin(1000), stopPushWithin(1500)]).then(() => form.submit());
    });
}
