import assert from 'node:assert/strict';
import { beforeEach, mock, test } from 'node:test';

import { failureMessage, OfflineStore, sendEntry } from '../../resources/js/modules/offline-store.js';

/** A store over a plain Map instead of IndexedDB. */
function memoryStore(records) {
    const store = new OfflineStore(() => Promise.resolve());
    const rows = new Map(records.map((record) => [record.id, record]));
    store.rows = rows;
    store.run = async (mode, operation) =>
        operation({ getAll: () => [...rows.values()], delete: (id) => rows.delete(id), put: (record) => rows.set(record.id, record) });
    return store;
}

const response = (status, body = {}) => ({ ok: status < 400, status, json: async () => body });

beforeEach(() => {
    globalThis.document = { body: { dataset: { signedIn: '1' } }, dispatchEvent: () => {}, querySelector: () => ({ content: 'csrf' }), getElementById: () => null };
    Object.defineProperty(globalThis, 'navigator', { value: { onLine: true }, configurable: true });
    globalThis.window = { location: { reload: () => {} } };
    globalThis.CustomEvent = class { constructor(type) { this.type = type; } };
    mock.method(globalThis, 'setTimeout', () => 0);
    mock.method(console, 'info', () => {});
    mock.method(console, 'error', () => {});
});

test('an entry is sent with its owner, without its local id', async () => {
    globalThis.fetch = mock.fn(async () => response(201));

    await sendEntry({ id: 4, owner: '1', entry: 'Hi', error: 'old' }, 'csrf');

    assert.deepEqual(JSON.parse(fetch.mock.calls[0].arguments[1].body), { owner: '1', entry: 'Hi' });
});

test('sent entries go, refused ones stay with the reason', async () => {
    const store = memoryStore([{ id: 1, owner: '1', entry: 'Fine' }, { id: 2, owner: '1', entry: 'Bad' }, { id: 3, owner: '2', entry: 'Not mine' }]);
    globalThis.fetch = async (url, { body }) =>
        JSON.parse(body).entry === 'Fine' ? response(201) : response(422, { errors: { title: ['The title is too long.'] } });

    await store.sync();

    assert.deepEqual([...store.rows.keys()], [2, 3]);
    assert.equal(store.rows.get(2).error, 'The title is too long.');
    assert.equal(store.rows.get(3).error, undefined);
});

test('the reason is one people can act on', async () => {
    assert.match(await failureMessage(response(401)), /log in/i);
    assert.match(await failureMessage(response(419)), /log in/i);
    assert.match(await failureMessage(response(500)), /try again/i);
});

test('deleting an account forgets only that person’s waiting entries', async () => {
    const store = memoryStore([{ id: 1, owner: '1' }, { id: 2, owner: '2' }]);

    await store.forget('1');

    assert.deepEqual([...store.rows.keys()], [2]);
});

test('a refused entry is only tried again when asked, so it does not fail on every page', async () => {
    const store = memoryStore([{ id: 1, owner: '1', entry: 'Bad' }]);
    globalThis.fetch = mock.fn(async () => response(422));

    await store.sync();
    await store.sync();
    assert.equal(fetch.mock.callCount(), 1);

    await store.sync({ retryRefused: true });
    assert.equal(fetch.mock.callCount(), 2);
});

test('an entry the server could not take right now is tried again by itself', async () => {
    const store = memoryStore([{ id: 1, owner: '1', entry: 'Fine' }]);
    globalThis.fetch = mock.fn(async () => response(500));

    await store.sync();
    await store.sync();

    assert.equal(fetch.mock.callCount(), 2);
});
