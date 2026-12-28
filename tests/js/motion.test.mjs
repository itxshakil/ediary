import assert from 'node:assert/strict';
import { beforeEach, mock, test } from 'node:test';

import { decode, numberIn, roll, stackOffsets } from '../../resources/js/modules/motion.js';
import { initRemovals } from '../../resources/js/modules/removal.js';

beforeEach(() => {
    globalThis.window = { matchMedia: () => ({ matches: true }) };
});

test('without motion, numbers and words change at once', () => {
    const count = { textContent: '9' };
    roll(count, 10);
    assert.equal(count.textContent, 10);

    const prompt = { textContent: 'Old' };
    decode(prompt, 'What made you smile?');
    assert.equal(prompt.textContent, 'What made you smile?');
});

test('a number still rolling is read as the number it is going to', () => {
    assert.equal(numberIn({ textContent: '991010', dataset: { value: '10' } }), 10);
    assert.equal(numberIn({ textContent: ' 4 ' }), 4);
});

test('hearing the same number again does not interrupt the roll', () => {
    const rolling = { textContent: '01', dataset: { value: '1' } };
    roll(rolling, 1);
    assert.equal(rolling.textContent, '01');
});

test('toasts pile up behind the newest and spread by their own heights', () => {
    // Newest first.
    // Each one's top edge shows, however tall the one in front is.
    assert.deepEqual(stackOffsets([60, 80, 40], false), [0, 0, 40]);
    assert.deepEqual(stackOffsets([60, 80, 40], true), [0, 68, 156]);
});

function removable(response) {
    let submit;
    const item = { remove: mock.fn() };
    const count = { textContent: '3' };
    const messages = [];
    mock.method(console, 'info', (message) => messages.push(message));
    mock.method(console, 'error', () => {});
    globalThis.FormData = class {};
    globalThis.fetch = mock.fn(response);
    globalThis.document = { addEventListener: (type, listener) => (submit = listener), getElementById: () => null, querySelector: () => count };
    const form = {
        action: '/comments/4',
        dataset: { remove: 'Comment deleted.', removeCount: '[data-comment-count]' },
        matches: () => true,
        closest: (selector) => (selector === '[data-removable]' ? item : null),
    };
    initRemovals();
    const event = { target: form, preventDefault: mock.fn() };
    return { item, count, messages, event, send: () => submit(event) };
}

test('a deleted item leaves the page and its count without a reload', async () => {
    const { item, count, messages, event, send } = removable(async () => ({ ok: true }));

    await send();

    assert.equal(event.preventDefault.mock.callCount(), 1);
    assert.equal(fetch.mock.calls[0].arguments[1].headers.Accept, 'application/json');
    assert.equal(item.remove.mock.callCount(), 1);
    assert.equal(count.textContent, 2);
    assert.match(messages[0], /Comment deleted/);
});

test('an item that could not be deleted stays, and says so', async () => {
    const { item, count, messages, send } = removable(async () => ({ ok: false, status: 500 }));

    await send();

    assert.equal(item.remove.mock.callCount(), 0);
    assert.equal(count.textContent, '3');
    assert.match(messages[0], /could not be deleted/);
});
