export const SHARE_CACHE = 'ediary-share';

/**
 * Text another app sent through "Share to Ediary", as { title, entry }, or null. The service worker
 * stores it and opens the form with ?shared. Offline that page can't open, so every new-entry form
 * looks for text still waiting; it can be taken only once.
 */
export async function takeShared() {
    if (!('caches' in window)) return null;

    if (new URLSearchParams(window.location.search).has('shared')) {
        window.history.replaceState(window.history.state, '', window.location.pathname);
    }

    const response = await caches.match('/share', { cacheName: SHARE_CACHE });
    if (!response) return null;

    const { title, text, url } = await response.json();
    await caches.delete(SHARE_CACHE);

    // Many apps put the link in the text as well.
    return { title, entry: [text, text.includes(url) ? '' : url].filter(Boolean).join('\n') };
}
