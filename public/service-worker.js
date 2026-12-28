// Generated on `npm run build` from Vite's manifest; see scripts/generate-sw-precache.mjs.
try {
    importScripts('/build/sw-precache.js');
} catch (error) {
    console.warn('No build manifest found; precaching core assets only.', error);
}

const BUILD = self.__EDIARY_BUILD ?? { version: 'dev', assets: [] };
// Hashed build files: a new build gets a new cache. Icons, manifest and the offline page rarely
// change, so they live in a stable cache (bump CORE_CACHE when one of them does).
const STATIC_CACHE = `ediary-static-${BUILD.version}`;
const CORE_CACHE   = 'ediary-core-v4';
// Bumped from v12 to drop the signed-in pages older workers cached (#46).
const PAGE_CACHE   = 'ediary-pages-v13';

// Text shared from another app waits here until the entry form takes it (share-target.js).
const SHARE_CACHE  = 'ediary-share';

const ONE_WEEK = 7 * 24 * 60 * 60 * 1000;

const CORE_PAGES = ['/', '/blog', '/faq'];

// Only guest-safe pages are kept for offline use. Anything else may show someone's diary, so a
// page missing from this list just isn't available offline. Logout still clears the lot, because
// the navbar on these pages shows the signed-in person's name.
const PUBLIC_PAGES = ['/', '/about', '/faq', '/security', '/for-students', '/contact', '/blog', '/write'];
const PUBLIC_PREFIXES = ['/blogs/', '/journal-prompts'];

// The entry form shown without a connection. It belongs to a build, because it links the build's files.
const OFFLINE_PAGE = '/offline';

const CORE_FILES = [
    '/offline.html',
    '/manifest.webmanifest',

    '/icons/app/any-192.png',
    '/icons/app/any-512.png',
    '/icons/app/maskable-192.png',
    '/icons/app/monochrome-96.png',
];

self.addEventListener('install', event => {
    event.waitUntil(
        Promise.all([
            precache(STATIC_CACHE, [...BUILD.assets, OFFLINE_PAGE]),
            precache(CORE_CACHE, CORE_FILES),
            precache(PAGE_CACHE, CORE_PAGES),
        ]).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(
                keys
                    .filter(key => ![STATIC_CACHE, CORE_CACHE, PAGE_CACHE, SHARE_CACHE].includes(key))
                    .map(key => caches.delete(key))
            )
        )
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);

    if (event.request.method === 'POST' && url.origin === self.location.origin && url.pathname === '/share') {
        event.respondWith(receiveShare(event.request));
        return;
    }

    if (event.request.method !== 'GET') return;

    if (event.request.mode === 'navigate') {
        event.respondWith(networkFirstPage(event.request));
        return;
    }

    if (isStaticAsset(url.pathname)) {
        event.respondWith(cacheFirstStatic(event.request));
        return;
    }

    event.respondWith(networkWithFallback(event.request));
});

// Keeps the shared text on this device: it never appears in a URL or reaches the server unsaved.
async function receiveShare(request) {
    const form = await request.formData();
    const shared = Object.fromEntries(['title', 'text', 'url'].map(key => [key, String(form.get(key) ?? '')]));
    const cache = await caches.open(SHARE_CACHE);
    await cache.put('/share', new Response(JSON.stringify(shared)));

    return Response.redirect(new URL('/diaries/create?shared=1', self.location.origin), 303);
}

function isPublicPage(pathname) {
    return PUBLIC_PAGES.includes(pathname) || PUBLIC_PREFIXES.some(prefix => pathname.startsWith(prefix));
}

function isStaticAsset(pathname) {
    return pathname.match(/\.(js|css|png|jpg|jpeg|svg|webp|woff2)$/);
}

async function cacheFirstStatic(request) {
    // Content-hashed build files never change, so they are never revalidated or expired.
    const hashed = new URL(request.url).pathname.startsWith('/build/');
    const cache = await caches.open(hashed ? STATIC_CACHE : CORE_CACHE);
    const cached = await caches.match(request);

    if (cached && (hashed || !isExpired(cached))) {
        if (!hashed) revalidateStatic(request, cache);
        return cached;
    }

    try {
        const fresh = await fetch(request);
        if (fresh.ok) {
            await putWithTimestamp(cache, request, fresh.clone());
        }
        return fresh;
    } catch (error) {
        // Offline: a stale copy beats a page without its styles or scripts.
        if (cached) return cached;
        throw error;
    }
}

// Fetches only what the cache doesn't already hold, so a new build doesn't re-download unchanged files.
async function precache(cacheName, urls) {
    const cache = await caches.open(cacheName);
    const missing = (await Promise.all(urls.map(async url => ((await cache.match(url)) ? null : url)))).filter(Boolean);

    await Promise.all(missing.map(async url => {
        const response = await fetch(url, { cache: 'reload' });
        if (!response.ok) {
            throw new Error(`Precache failed for ${url}: ${response.status}`);
        }
        // e.g. /home redirects guests to /login; don't store the login page as /home.
        if (response.redirected) return;
        await putWithTimestamp(cache, url, response);
    }));
}

async function networkFirstPage(request) {
    const cache = await caches.open(PAGE_CACHE);

    try {
        const fresh = await fetch(request);
        // A redirected response can't answer a navigation later (e.g. "/" sends signed-in people to /home).
        if (fresh.ok && !fresh.redirected && isPublicPage(new URL(request.url).pathname)) {
            await putWithTimestamp(cache, request, fresh.clone());
        }
        return fresh;
    } catch {
        // The installed app opens /home?utm_source=homescreen; offline, the cached /home will do.
        return (
            (await cache.match(request)) ||
            (await cache.match(request, { ignoreSearch: true })) ||
            (await caches.match(OFFLINE_PAGE)) ||
            (await caches.match('/offline.html'))
        );
    }
}

async function networkWithFallback(request) {
    try {
        return await fetch(request);
    } catch {
        if (request.mode === 'navigate') {
            return caches.match('/offline.html');
        }
        throw new Error('Network failed');
    }
}

function isExpired(response) {
    const time = response.headers.get('sw-cache-time');
    if (!time) return true;
    return Date.now() - Number(time) > ONE_WEEK;
}

async function putWithTimestamp(cache, request, response) {
    const headers = new Headers(response.headers);
    headers.set('sw-cache-time', Date.now().toString());

    const timedResponse = new Response(await response.clone().blob(), {
        status: response.status,
        statusText: response.statusText,
        headers
    });

    await cache.put(request, timedResponse);
}

function revalidateStatic(request, cache) {
    const ext = request.url.split('.').pop();

    // JS & CSS → revalidate aggressively
    if (ext === 'js' || ext === 'css') {
        fetch(request).then(res => {
            if (res.ok) putWithTimestamp(cache, request, res);
        }).catch(() => {});
        return;
    }

    // Images → revalidate lazily
    setTimeout(() => {
        fetch(request).then(res => {
            if (res.ok) putWithTimestamp(cache, request, res);
        }).catch(() => {});
    }, 3000);
}

self.addEventListener('sync', event => {
    if (event.tag === 'sync-diary-entries') {
        event.waitUntil(syncOfflineEntries());
    }
});

// An evening reminder. The server only sends one to people who haven't written today.
self.addEventListener('push', event => {
    const { title, ...options } = event.data.json();
    event.waitUntil(self.registration.showNotification(title, options));
});

// Browsers renew their push address now and then; the server needs the new one.
self.addEventListener('pushsubscriptionchange', event => {
    event.waitUntil(renewSubscription(event));
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    event.waitUntil(event.action === 'later' ? remindLater(event.notification) : openPage(event.notification.data.url));
});

// The server sends the second reminder, so it comes with the app closed too.
async function remindLater({ title, icon, badge, tag, actions, data }) {
    let answer;
    try {
        answer = await fetch(data.later, { method: 'POST' });
    } catch (error) {
        console.warn('Could not ask for a later reminder:', error);
        return self.registration.showNotification(title, { body: "You're offline. Try again when you're back.", icon, badge, tag, actions, data });
    }
    if (answer.ok) return;

    await self.registration.showNotification("It's too late to remind you again today", { body: 'There is still time for a line or two.', icon, badge, tag, data: { url: data.url } });
}

async function openPage(url) {
    // A hard refresh leaves a window without a worker, and a worker can only navigate windows it controls.
    await self.clients.claim();
    const [open] = await self.clients.matchAll({ type: 'window' });

    if (!open) {
        try {
            await self.clients.openWindow(url);
        } catch (error) {
            console.warn('The browser refused to open a window for the reminder:', error);
        }
        return;
    }

    await open.focus();
    await open.navigate(url);
}

async function renewSubscription({ oldSubscription, newSubscription }) {
    const subscription = newSubscription
        ?? await self.registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: oldSubscription.options.applicationServerKey });
    const { endpoint, keys } = subscription.toJSON();

    await fetch('/settings/push', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ endpoint, keys, encoding: 'aes128gcm' })
    });
}

// An open page sends waiting entries itself, so it can show how that went (offline-store.js). With the
// app closed the worker does it. Entries it can't send stay for the page to explain.
async function syncOfflineEntries() {
    const windows = await self.clients.matchAll({ type: 'window' });
    if (windows.length > 0) {
        windows.forEach(client => client.postMessage({ type: 'SYNC_REQUIRED' }));
        return;
    }

    const db = await asPromise(indexedDB.open('DiaryOfflineDB'));
    try {
        // Nothing was ever written offline on this device.
        if (!db.objectStoreNames.contains('pendingEntries')) return;

        const store = mode => db.transaction('pendingEntries', mode).objectStore('pendingEntries');
        for (const { id, error, refused, ...fields } of await asPromise(store('readonly').getAll())) {
            // Without an owner there is no telling whose it is; the server checks the rest.
            if (fields.owner === undefined || refused) continue;

            // A lost connection throws, and the browser tries the whole sync again later.
            const response = await fetch('/diary/sync', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(fields)
            });
            if (response.ok) await asPromise(store('readwrite').delete(id));
        }

        await showOnIcon((await asPromise(store('readonly').getAll())).length);
    } finally {
        db.close();
    }
}

async function showOnIcon(count) {
    if (!('setAppBadge' in self.navigator)) return;
    await (count > 0 ? self.navigator.setAppBadge(count) : self.navigator.clearAppBadge());
}

function asPromise(request) {
    return new Promise((resolve, reject) => {
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}
