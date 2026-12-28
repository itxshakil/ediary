import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { beforeEach, test } from 'node:test';
import vm from 'node:vm';

// The worker is a classic script, so it runs here in a sandbox with fake caches and fetch.
const source = readFileSync(new URL('../../public/service-worker.js', import.meta.url), 'utf8');

let pages;
let fetchListener;
let online;
let syncListener;
let windows;
let waiting;
let sent;
let answer;
let handlers;
let shown;
let badges;
let popupsBlocked;
let warnings;
let asked;
let laterAnswer;

beforeEach(() => {
    pages = new Map();
    online = true;
    windows = [];
    waiting = new Map();
    sent = [];
    answer = 201;
    handlers = {};
    shown = [];
    badges = [];
    popupsBlocked = false;
    warnings = [];
    asked = [];
    const pageCache = {
        put: async (request, response) => pages.set(new URL(request.url ?? request, 'https://ediary.test').pathname, response),
        match: async (request) => pages.get(new URL(request.url ?? request, 'https://ediary.test').pathname),
    };
    const self = {
        location: { origin: 'https://ediary.test' },
        addEventListener: (type, listener) => {
            handlers[type] = listener;
            if (type === 'fetch') fetchListener = listener;
            if (type === 'sync') syncListener = listener;
        },
        clients: {
            // Like the browser: a window without a worker (after a hard refresh) is left out until it is claimed.
            matchAll: async () => windows.filter(({ uncontrolled }) => !uncontrolled),
            claim: async () => windows.forEach((client) => (client.uncontrolled = false)),
            openWindow: async (url) => {
                if (popupsBlocked) throw new Error('Not allowed to open a window.');
                windows.push({ url, opened: true });
            },
        },
        registration: { showNotification: async (title, options) => shown.push({ title, ...options }) },
        navigator: { setAppBadge: async (count) => badges.push(count), clearAppBadge: async () => badges.push(0) },
    };

    vm.runInNewContext(source, {
        self,
        importScripts: () => {},
        queueMicrotask,
        console: { ...console, warn: (...args) => warnings.push(args) },
        URL,
        Headers,
        Response,
        caches: { open: async () => pageCache, match: async (path) => (path === '/offline' ? new Response('offline form') : undefined) },
        indexedDB: fakeIndexedDB(),
        fetch: async (url, options) => {
            if (!online) throw new TypeError('Failed to fetch');
            if (String(url).includes('/reminders/later/')) {
                asked.push(`${options.method} ${url}`);
                return new Response(null, { status: laterAnswer });
            }
            if (url === '/diary/sync') {
                sent.push(JSON.parse(options.body));
                return new Response('{}', { status: answer });
            }
            return new Response('<p>page</p>', { status: 200 });
        },
    });
});

/** Just enough of IndexedDB for the worker: open, getAll and delete over a Map. */
function fakeIndexedDB() {
    const request = (result) => {
        const pending = { result };
        queueMicrotask(() => pending.onsuccess?.());
        return pending;
    };
    const store = { getAll: () => request([...waiting.values()]), delete: (id) => request(waiting.delete(id)) };
    const db = { objectStoreNames: { contains: () => true }, transaction: () => ({ objectStore: () => store }), close: () => {} };
    return { open: () => request(db) };
}

async function backgroundSync() {
    let done;
    syncListener({ tag: 'sync-diary-entries', waitUntil: (promise) => (done = promise) });
    await done;
}

async function visit(path) {
    let responded;
    fetchListener({
        request: { method: 'GET', mode: 'navigate', url: `https://ediary.test${path}` },
        respondWith: (promise) => (responded = promise),
    });
    return responded;
}

test('signed-in pages are never cached', async () => {
    for (const path of ['/home', '/diaries', '/diaries/5/edit', '/diary/stats', '/settings', '/user/shakil']) {
        await visit(path);
    }

    assert.deepEqual([...pages.keys()], []);
});

test('without a connection, pages that are not kept show the offline form', async () => {
    online = false;

    for (const path of ['/home?utm_source=homescreen', '/diaries/create']) {
        assert.equal(await (await visit(path)).text(), 'offline form');
    }
});

test('public pages are kept for offline use', async () => {
    await visit('/faq');
    await visit('/blogs/how-to-start-writing-a-diary');

    assert.deepEqual([...pages.keys()], ['/faq', '/blogs/how-to-start-writing-a-diary']);
});

test('text shared from another app stays on the device and opens the entry form', async () => {
    const form = new FormData();
    form.set('text', 'Shared words');
    let responded;
    fetchListener({
        request: new Request('https://ediary.test/share', { method: 'POST', body: form }),
        respondWith: (promise) => (responded = promise),
    });

    const response = await responded;
    assert.equal(response.status, 303);
    assert.equal(response.headers.get('location'), 'https://ediary.test/diaries/create?shared=1');
    assert.deepEqual(await pages.get('/share').json(), { title: '', text: 'Shared words', url: '' });
});

test('with the app closed, the worker sends waiting entries itself', async () => {
    waiting.set(1, { id: 1, owner: '7', entry: 'On a plane' });
    waiting.set(2, { id: 2, entry: 'From before entries had an owner' });

    await backgroundSync();

    assert.deepEqual(sent, [{ owner: '7', entry: 'On a plane' }]);
    assert.deepEqual([...waiting.keys()], [2]);
});

test('a refused entry stays for the app to explain, and a lost connection is retried', async () => {
    waiting.set(1, { id: 1, owner: '7', entry: 'Someone else is signed in' });
    answer = 409;
    await backgroundSync();
    assert.deepEqual([...waiting.keys()], [1]);

    online = false;
    await assert.rejects(backgroundSync());
    assert.deepEqual([...waiting.keys()], [1]);
});

test('with the app open, the page sends them so it can show the result', async () => {
    const messages = [];
    windows = [{ postMessage: ({ type }) => messages.push(type) }];
    waiting.set(1, { id: 1, owner: '7', entry: 'Hi' });

    await backgroundSync();

    assert.deepEqual(messages, ['SYNC_REQUIRED']);
    assert.deepEqual(sent, []);
});

async function dispatch(type, event) {
    let done;
    handlers[type]({ ...event, waitUntil: (promise) => (done = promise) });
    await done;
}

test('a pushed reminder is shown as it was sent', async () => {
    await dispatch('push', { data: { json: () => ({ title: 'Keep going', body: 'What made you smile?', tag: 'reminder', data: { url: '/diaries/create' } }) } });

    assert.deepEqual(shown, [{ title: 'Keep going', body: 'What made you smile?', tag: 'reminder', data: { url: '/diaries/create' } }]);
});

test('opening a reminder uses the window that is already there', async () => {
    const visited = [];
    const notification = { close: () => {}, data: { url: '/diaries/create' } };
    windows = [{ url: 'https://ediary.test/home', focus: async () => visited.push('focus'), navigate: async (url) => visited.push(url) }];
    await dispatch('notificationclick', { notification });
    assert.deepEqual(visited, ['focus', '/diaries/create']);

    windows = [];
    await dispatch('notificationclick', { notification });
    assert.equal(windows[0].url, '/diaries/create');
});

test('opening a reminder uses a window that was hard refreshed', async () => {
    const visited = [];
    windows = [{ uncontrolled: true, focus: async () => visited.push('focus'), navigate: async (url) => visited.push(url) }];

    await dispatch('notificationclick', { notification: { close: () => {}, data: { url: '/diaries/create' } } });

    assert.deepEqual(visited, ['focus', '/diaries/create']);
    assert.equal(windows.length, 1);
});

test('a browser that refuses to open a window is logged, not thrown', async () => {
    popupsBlocked = true;

    await dispatch('notificationclick', { notification: { close: () => {}, data: { url: '/diaries/create' } } });

    assert.equal(warnings.length, 1);
});

/** A tap on "Remind me later", and what the server says to it. */
async function tapLater(status) {
    laterAnswer = status;
    const data = { url: '/diaries/create', later: 'https://ediary.test/reminders/later/7?signature=x' };
    const notification = { close: () => {}, title: 'Keep going', body: 'What made you smile?', tag: 'reminder', actions: [{ action: 'later', title: 'Remind me later' }], data };
    await dispatch('notificationclick', { action: 'later', notification });
}

test('remind me later asks the server and opens nothing', async () => {
    await tapLater(204);

    assert.deepEqual(asked, ['POST https://ediary.test/reminders/later/7?signature=x']);
    assert.deepEqual([windows, shown], [[], []]);
});

test('remind me later without a connection brings the notification back', async () => {
    online = false;
    await tapLater(204);

    assert.equal(shown[0].title, 'Keep going');
    assert.match(shown[0].body, /offline/);
    assert.equal(shown[0].actions.length, 1);
});

test('remind me later says so when it is too late for today', async () => {
    await tapLater(409);

    assert.match(shown[0].title, /too late/i);
    assert.equal(shown[0].actions, undefined);
    assert.deepEqual({ ...shown[0].data }, { url: '/diaries/create' });
});

test('the app icon counts what is still waiting after a background sync', async () => {
    waiting.set(1, { id: 1, owner: '7', entry: 'Sent' });
    waiting.set(2, { id: 2, owner: '7', entry: 'Refused before', refused: true });

    await backgroundSync();

    assert.deepEqual(badges, [1]);
});
