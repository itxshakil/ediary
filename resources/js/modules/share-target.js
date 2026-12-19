const SHARE_CACHE = 'ediary-share';

/**
 * Text another app sent through "Share to Ediary", as { title, entry }, or null. The service worker
 * stores it and opens the form with ?shared; it can be taken only once.
 */
export async function takeShared() {
    if (!new URLSearchParams(window.location.search).has('shared') || !('caches' in window)) return null;

    window.history.replaceState(window.history.state, '', window.location.pathname);

    const cache = await caches.open(SHARE_CACHE);
    const response = await cache.match('/share');
    if (!response) return null;

    const { title, text, url } = await response.json();
    await cache.delete('/share');

    // Many apps put the link in the text as well.
    return { title, entry: [text, text.includes(url) ? '' : url].filter(Boolean).join('\n') };
}
