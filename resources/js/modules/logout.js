import { clearDraft } from './draft.js';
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

// Logout must never hang on a slow or broken Cache Storage.
export function clearCachedPagesWithin(ms) {
    return Promise.race([clearCachedPages().catch(() => {}), new Promise((resolve) => setTimeout(resolve, ms))]);
}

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
        clearCachedPagesWithin(1000).then(() => form.submit());
    });
}
