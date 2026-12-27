/** The offline page stands in for whatever was asked for, so loading again brings the real page. */
export function initOfflinePage() {
    if (document.body.dataset.offlinePage === undefined) return;

    // What is being written is in the draft, which the entry form picks up again.
    window.addEventListener('online', () => window.location.reload());
    document.querySelector('[data-offline-retry]').addEventListener('click', () => window.location.reload());
}
