import { toast } from './toast.js';
import { currentWriter } from './writer.js';

const DB_NAME = 'DiaryOfflineDB';
const DB_VERSION = 2;
const STORE = 'pendingEntries';

/**
 * Entries written without a connection, kept in IndexedDB until they reach the server.
 * Each record is { id, owner, title, entry, mood, tags, privacy, allow_comments, created_at, error, refused } with tags as a comma-separated
 * string. On a shared device only its owner sees or syncs an entry; records from before `owner` belong to anyone.
 */
export class OfflineStore {
    constructor(open = openDatabase) {
        this.isSyncing = false;
        this.ready = open();
    }

    async run(mode, operation) {
        const db = await this.ready;

        return new Promise((resolve, reject) => {
            const request = operation(db.transaction(STORE, mode).objectStore(STORE));
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    }

    async save(fields) {
        const id = await this.run('readwrite', (store) => store.add({ ...fields, owner: currentWriter(), created_at: new Date().toISOString() }));

        toast({ type: 'info', title: 'Entry saved offline', message: 'It will sync when you are back online.' });
        announceChange();
        requestPersistentStorage();
        requestBackgroundSync();

        return id;
    }

    async pending() {
        const entries = await this.run('readonly', (store) => store.getAll());

        return entries.filter(({ owner }) => owner === undefined || owner === currentWriter());
    }

    async remove(id) {
        await this.run('readwrite', (store) => store.delete(id));
        announceChange();
    }

    /** Drops what one person still had waiting on this device, after they deleted their account. */
    async forget(owner) {
        const entries = await this.run('readonly', (store) => store.getAll());
        await Promise.all(entries.filter((entry) => entry.owner === owner).map(({ id }) => this.remove(id)));
    }

    /** An entry the server refused would be refused again, so that waits until the writer asks. */
    async sync({ retryRefused = false } = {}) {
        if (!navigator.onLine || this.isSyncing) return;

        this.isSyncing = true;

        try {
            const entries = (await this.pending()).filter(({ refused }) => retryRefused || !refused);
            if (entries.length === 0) return;

            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const errors = await Promise.all(entries.map((entry) => this.send(entry, csrf)));

            const failed = errors.filter(Boolean).length;
            const synced = errors.length - failed;
            announceChange();

            if (synced > 0) {
                toast({
                    type: failed > 0 ? 'warning' : 'success',
                    title: 'Sync complete',
                    message: `${synced} ${synced === 1 ? 'entry' : 'entries'} synced${failed > 0 ? `, ${failed} failed` : ''}.`,
                });
                setTimeout(() => window.location.reload(), 2000);
            } else {
                toast({ type: 'error', title: 'Sync failed', message: errors[0] });
            }
        } catch (error) {
            console.error('Sync failed:', error);
            toast({ type: 'error', title: 'Sync failed', message: 'Your entries are still on this device.' });
        } finally {
            this.isSyncing = false;
        }
    }

    /** Sends one entry and forgets it; a refused one stays with the reason, which is also returned. */
    async send(entry, csrf) {
        let error;
        let refused = false;
        try {
            const response = await sendEntry(entry, csrf);
            if (response.ok) {
                await this.run('readwrite', (store) => store.delete(entry.id));
                return null;
            }
            refused = response.status === 422;
            error = await failureMessage(response);
        } catch (cause) {
            console.error(`Sync of entry ${entry.id} failed:`, cause);
            error = "The connection dropped. It's still on this device.";
        }

        await this.run('readwrite', (store) => store.put({ ...entry, error, refused }));
        return error;
    }
}

/** `id`, `error` and `refused` only mean something on this device. */
export function sendEntry({ id, error, refused, ...fields }, csrf) {
    return fetch('/diary/sync', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(fields),
    });
}

/** Why the server refused an entry, in words the writer can act on. */
export async function failureMessage(response) {
    if (response.status === 401 || response.status === 419) return 'Log in again, then sync.';
    if (response.status === 422) {
        const { errors = {} } = await response.json();
        return Object.values(errors)[0]?.[0] ?? 'This entry could not be saved.';
    }

    return "It couldn't be saved. Please try again later.";
}

/** Tells the waiting list (waiting-entries.js) to look again. */
const announceChange = () => document.dispatchEvent(new CustomEvent('waiting-entries:change'));

function openDatabase() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, DB_VERSION);

        request.onerror = () => reject(request.error);
        request.onsuccess = () => resolve(request.result);
        request.onupgradeneeded = (event) => {
            const db = request.result;
            const store = db.objectStoreNames.contains(STORE)
                ? request.transaction.objectStore(STORE)
                : db.createObjectStore(STORE, { keyPath: 'id', autoIncrement: true });

            if (event.oldVersion === 1) {
                migrateFromV1(store);
            }
        };
    });
}

// Lets the browser send waiting entries once there is a connection, even after the app is closed.
async function requestBackgroundSync() {
    try {
        const registration = await navigator.serviceWorker?.ready;
        await registration?.sync?.register('sync-diary-entries');
    } catch (error) {
        console.warn('Background sync is not available:', error);
    }
}

// v1 nested the form fields under `entry`, kept synced rows around and indexed unused fields.
function migrateFromV1(store) {
    ['timestamp', 'synced'].forEach((index) => store.indexNames.contains(index) && store.deleteIndex(index));

    store.openCursor().onsuccess = (event) => {
        const cursor = event.target.result;
        if (!cursor) return;

        const { id, entry, synced, created_at } = cursor.value;
        if (synced === true) {
            cursor.delete();
        } else if (typeof entry === 'object' && entry !== null) {
            const tags = Array.isArray(entry.tags) ? entry.tags.join(',') : (entry.tags ?? '');
            cursor.update({ id, title: entry.title, entry: entry.entry, mood: entry.mood, tags, privacy: entry.privacy, created_at });
        }
        cursor.continue();
    };
}

// Without this the browser may evict IndexedDB under storage pressure, losing unsynced entries.
async function requestPersistentStorage() {
    if (!navigator.storage?.persist) return;

    try {
        if (!(await navigator.storage.persisted())) {
            await navigator.storage.persist();
        }
    } catch (error) {
        console.error('Persistent storage request failed:', error);
    }
}

// Without IndexedDB (tests, very old browsers) the store reports the problem when it is first used.
export const offlineStore = new OfflineStore('indexedDB' in globalThis ? openDatabase : () => Promise.resolve(null));

function showConnectionBanner(online) {
    const banner = document.getElementById('connection-status');
    if (!banner) return;

    banner.className = online ? 'hidden' : 'fixed inset-x-0 top-0 z-50 bg-yellow-500 py-2 text-center text-sm font-medium text-white';
    banner.textContent = online ? '' : "⚠️ You're offline - entries will be saved locally";
}

export function initOfflineSync() {
    // Pending entries belong to a signed-in person; on guest pages a sync would only fail.
    if (!document.body.hasAttribute('data-signed-in')) return;

    window.addEventListener('online', () => {
        showConnectionBanner(true);
        toast({ type: 'success', title: 'Back online', message: 'Syncing your offline entries…' });
        offlineStore.sync();
    });
    window.addEventListener('offline', () => {
        showConnectionBanner(false);
        toast({ type: 'warning', title: "You're offline", message: 'Your entries will be saved on this device.' });
    });
    navigator.serviceWorker?.addEventListener('message', (event) => {
        if (event.data?.type === 'SYNC_REQUIRED') {
            offlineStore.sync();
        }
    });

    offlineStore.sync();
}
