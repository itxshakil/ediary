import assert from 'node:assert/strict';
import { beforeEach, mock, test } from 'node:test';

import { initBusyForms, setBusy } from '../../resources/js/modules/busy-button.js';

let submit;
let pageshow;
let button;
let form;

beforeEach(() => {
    mock.timers.reset();
    mock.timers.enable({ apis: ['setTimeout'] });
    const attributes = {};
    button = {
        getAttribute: (name) => attributes[name] ?? null,
        setAttribute: (name, value) => (attributes[name] = value),
        removeAttribute: (name) => delete attributes[name],
    };
    form = { matches: () => true, querySelector: () => button };
    globalThis.document = {
        addEventListener: (type, fn) => (submit = fn),
        querySelectorAll: () => [button],
    };
    globalThis.window = { addEventListener: (type, fn) => (pageshow = fn) };
    initBusyForms();
});

const isBusy = () => button.getAttribute('aria-busy') === 'true';
const event = (extra = {}) => ({ target: form, submitter: button, defaultPrevented: false, preventDefault: mock.fn(), ...extra });

test('submitting shows progress and a second submit is ignored', () => {
    const first = event();
    submit(first);
    assert.equal(isBusy(), true);
    assert.equal(first.preventDefault.mock.callCount(), 0);

    const second = event({ submitter: null });
    submit(second);
    assert.equal(second.preventDefault.mock.callCount(), 1);
});

test('a submit the form cancelled itself, such as an offline save, shows no progress', () => {
    submit(event({ defaultPrevented: true }));

    assert.equal(isBusy(), false);
});

test('coming Back to the page resets the button', () => {
    submit(event());
    pageshow();

    assert.equal(isBusy(), false);
});

test('the button recovers when no new page arrives', () => {
    setBusy(button, true);
    mock.timers.tick(9_999);
    assert.equal(isBusy(), true);

    mock.timers.tick(1);
    assert.equal(isBusy(), false);
});
