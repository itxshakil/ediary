import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { beforeEach, test } from 'node:test';
import vm from 'node:vm';

// The worker is a classic script, so it runs here in a sandbox with fake caches and fetch.
const source = readFileSync(new URL('../../public/service-worker.js', import.meta.url), 'utf8');

let pages;
let fetchListener;
let online;

beforeEach(() => {
    pages = new Map();
    online = true;
    const pageCache = {
        put: async (request, response) => pages.set(new URL(request.url ?? request, 'https://ediary.test').pathname, response),
        match: async (request) => pages.get(new URL(request.url ?? request, 'https://ediary.test').pathname),
    };
    const self = {
        location: { origin: 'https://ediary.test' },
        addEventListener: (type, listener) => type === 'fetch' && (fetchListener = listener),
    };

    vm.runInNewContext(source, {
        self,
        importScripts: () => {},
        console,
        URL,
        Headers,
        Response,
        caches: { open: async () => pageCache, match: async (path) => (path === '/offline' ? new Response('offline form') : undefined) },
        fetch: async () => {
            if (!online) throw new TypeError('Failed to fetch');
            return new Response('<p>page</p>', { status: 200 });
        },
    });
});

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
