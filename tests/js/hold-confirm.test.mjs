import assert from 'node:assert/strict';
import { beforeEach, mock, test } from 'node:test';

import { CLICK_MS, HOLD_MS, setupHoldConfirm } from '../../resources/js/modules/hold-confirm.js';

let now;
let handlers;
let form;
let dialog;
let status;
let classes;

const wait = (ms) => {
    now += ms;
    mock.timers.tick(ms);
};
const fire = (type, extra = {}) => handlers[type]({ button: 0, preventDefault() {}, ...extra });

beforeEach(() => {
    now = 0;
    mock.timers.reset();
    mock.timers.enable({ apis: ['setTimeout'] });
    mock.method(performance, 'now', () => now);
    handlers = {};
    classes = new Set();
    form = { requestSubmit: mock.fn() };
    dialog = { showModal: mock.fn(), close: mock.fn(), querySelector: () => ({ addEventListener() {} }) };
    status = { textContent: '' };
    globalThis.document = { getElementById: (id) => ({ form, dialog, status })[id] };
    globalThis.window = { addEventListener() {} };
    setupHoldConfirm({
        dataset: { holdConfirm: 'form', holdDialog: 'dialog', holdStatus: 'status' },
        style: { setProperty() {} },
        classList: { add: (name) => classes.add(name), remove: (name) => classes.delete(name) },
        addEventListener: (type, fn) => (handlers[type] = fn),
    });
});

test('holding long enough submits once, without opening the dialog', () => {
    fire('pointerdown');
    wait(HOLD_MS);
    fire('pointerup');
    fire('click');

    assert.equal(form.requestSubmit.mock.callCount(), 1);
    assert.equal(dialog.showModal.mock.callCount(), 0);
});

test('letting go early deletes nothing and says so', () => {
    fire('pointerdown');
    wait(HOLD_MS - 1);
    fire('pointerup');
    fire('click');
    wait(HOLD_MS);

    assert.equal(form.requestSubmit.mock.callCount(), 0);
    assert.equal(dialog.showModal.mock.callCount(), 0);
    assert.match(status.textContent, /Nothing was deleted/);
    assert.equal(classes.has('is-holding'), false);
});

test('dragging off the button cancels the hold', () => {
    fire('pointerdown');
    wait(CLICK_MS);
    fire('pointerleave');
    wait(HOLD_MS);

    assert.equal(form.requestSubmit.mock.callCount(), 0);
});

test('a plain click or an assistive technology click opens the dialog', () => {
    fire('pointerdown');
    wait(CLICK_MS - 1);
    fire('pointerup');
    fire('click');
    assert.equal(dialog.showModal.mock.callCount(), 1);

    fire('click');
    assert.equal(dialog.showModal.mock.callCount(), 2);
    assert.equal(form.requestSubmit.mock.callCount(), 0);
});

test('keys can hold too, and key repeat does not restart the timer', () => {
    fire('keydown', { key: 'Enter' });
    wait(HOLD_MS / 2);
    fire('keydown', { key: 'Enter', repeat: true });
    wait(HOLD_MS / 2);

    assert.equal(form.requestSubmit.mock.callCount(), 1);
});

test('a short key press opens the dialog', () => {
    fire('keydown', { key: ' ' });
    wait(50);
    fire('keyup', { key: ' ' });

    assert.equal(dialog.showModal.mock.callCount(), 1);
});

test('the right mouse button does nothing', () => {
    fire('pointerdown', { button: 2 });
    wait(HOLD_MS);

    assert.equal(form.requestSubmit.mock.callCount(), 0);
});
