import assert from 'node:assert/strict';
import { afterEach, beforeEach, mock, test } from 'node:test';

import { keepScreenOn } from '../../resources/js/modules/screen-awake.js';

let entry;
let held;
let answer;

const settled = () => new Promise((resolve) => setImmediate(resolve));

/** Like the browser's: it can also let go by itself, when the page is hidden. */
class Lock extends EventTarget {
    async release() {
        held = held.filter((lock) => lock !== this);
        this.dispatchEvent(new Event('release'));
    }
}

beforeEach(() => {
    mock.timers.enable({ apis: ['setTimeout'] });
    held = [];
    answer = async () => {
        const lock = new Lock();
        held.push(lock);
        return lock;
    };
    entry = new EventTarget();
    globalThis.document = Object.assign(new EventTarget(), { hidden: false, activeElement: null });
    Object.defineProperty(globalThis, 'navigator', { configurable: true, value: { wakeLock: { request: () => answer() } } });
    keepScreenOn(entry);
});

afterEach(() => mock.timers.reset());

async function happens(type) {
    if (type === 'focus') document.activeElement = entry;
    if (type === 'blur') document.activeElement = null;
    entry.dispatchEvent(new Event(type));
    await settled();
}

test('the screen stays on while writing and may sleep afterwards', async () => {
    await happens('focus');
    await happens('input');
    assert.equal(held.length, 1);

    await happens('blur');
    assert.equal(held.length, 0);
});

test('after five minutes without typing it may sleep, until the next word', async () => {
    await happens('focus');
    mock.timers.tick(4 * 60_000);
    await happens('input');
    mock.timers.tick(4 * 60_000);
    assert.equal(held.length, 1);

    mock.timers.tick(60_000);
    assert.equal(held.length, 0);

    await happens('input');
    assert.equal(held.length, 1);
});

test('coming back to the page keeps it on again', async () => {
    await happens('focus');
    document.hidden = true;
    await held[0].release();
    document.dispatchEvent(new Event('visibilitychange'));
    await settled();
    assert.equal(held.length, 0);

    document.hidden = false;
    document.dispatchEvent(new Event('visibilitychange'));
    await settled();
    assert.equal(held.length, 1);
});

test('leaving before the browser answers does not keep it on', async () => {
    const give = answer;
    let ready;
    answer = () => new Promise((resolve) => (ready = async () => resolve(await give())));

    await happens('focus');
    await happens('blur');
    await ready();
    await settled();

    assert.equal(held.length, 0);
});

test('a browser that refuses, as with a low battery, changes nothing', async () => {
    answer = async () => {
        throw new Error('NotAllowedError');
    };
    await happens('focus');

    assert.equal(held.length, 0);
});
