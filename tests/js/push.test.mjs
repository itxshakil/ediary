import assert from 'node:assert/strict';
import { beforeEach, mock, test } from 'node:test';

import { stopPush, subscribeWithin, subscriptionBody, toKey } from '../../resources/js/modules/push.js';

test('the server key becomes bytes', () => {
    assert.deepEqual([...toKey('AQL-_w')], [1, 2, 254, 255]);
});

test('a device is described by its address and keys', () => {
    const subscription = { toJSON: () => ({ endpoint: 'https://push.example/1', expirationTime: null, keys: { p256dh: 'a', auth: 'b' } }) };

    assert.deepEqual(subscriptionBody(subscription), { endpoint: 'https://push.example/1', keys: { p256dh: 'a', auth: 'b' }, encoding: 'aes128gcm' });
});

let subscription;

beforeEach(() => {
    subscription = { endpoint: 'https://push.example/1', unsubscribe: mock.fn(async () => true) };
    globalThis.window = { PushManager: class {} };
    globalThis.document = { cookie: '' };
    globalThis.fetch = mock.fn(async () => new Response(null, { status: 204 }));
    Object.defineProperty(globalThis, 'navigator', {
        value: { serviceWorker: { getRegistration: async () => ({ pushManager: { getSubscription: async () => subscription } }) } },
        configurable: true,
    });
});

test('stopping tells the server and the browser', async () => {
    await stopPush();

    assert.equal(JSON.parse(fetch.mock.calls[0].arguments[1].body).endpoint, 'https://push.example/1');
    assert.equal(subscription.unsubscribe.mock.callCount(), 1);
});

test('stopping still works in the browser when the server cannot be reached', async () => {
    mock.method(console, 'warn', () => {});
    globalThis.fetch = async () => Promise.reject(new Error('offline'));

    await stopPush();

    assert.equal(subscription.unsubscribe.mock.callCount(), 1);
});

test('nothing happens on a device that was never signed up', async () => {
    subscription = null;

    await assert.doesNotReject(stopPush());
    assert.equal(fetch.mock.callCount(), 0);
});

test('a push service that never answers is given up on, and a late answer is undone', async () => {
    let answer;
    const late = { unsubscribe: mock.fn(async () => true) };

    await assert.rejects(subscribeWithin(5, () => new Promise((resolve) => (answer = resolve))), /did not answer/);

    answer(late);
    await new Promise((resolve) => setTimeout(resolve, 0));
    assert.equal(late.unsubscribe.mock.callCount(), 1);
});
