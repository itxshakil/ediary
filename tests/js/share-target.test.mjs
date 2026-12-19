import assert from 'node:assert/strict';
import { beforeEach, test } from 'node:test';

import { takeShared } from '../../resources/js/modules/share-target.js';

let stored;

beforeEach(() => {
    stored = new Map();
    globalThis.caches = {
        match: async (key, { cacheName }) => (cacheName === 'ediary-share' ? stored.get(key) : undefined),
        delete: async () => stored.clear(),
    };
    globalThis.window = { caches, location: { search: '?shared=1', pathname: '/diaries/create' }, history: { replaceState: (state, title, url) => (window.url = url) } };
});

const share = (fields) => stored.set('/share', new Response(JSON.stringify({ title: '', text: '', url: '', ...fields })));

test('shared text is taken once and the address is cleaned up', async () => {
    share({ title: 'A song', text: 'Listen to this', url: 'https://example.com/song' });

    assert.deepEqual(await takeShared(), { title: 'A song', entry: 'Listen to this\nhttps://example.com/song' });
    assert.equal(window.url, '/diaries/create');
    assert.equal(await takeShared(), null);
});

test('a link already in the text is not repeated', async () => {
    share({ text: 'Look: https://example.com', url: 'https://example.com' });

    assert.equal((await takeShared()).entry, 'Look: https://example.com');
});

test('text shared while offline is still found on an ordinary visit', async () => {
    share({ text: 'Waiting' });
    window.location.search = '';

    assert.equal((await takeShared()).entry, 'Waiting');
    assert.equal(window.url, undefined);
    assert.equal(await takeShared(), null);
});
