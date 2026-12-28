import assert from 'node:assert/strict';
import { beforeEach, test } from 'node:test';

import { chooseTheme, currentTheme } from '../../resources/js/modules/theme.js';

let stored;
let root;
let metas;

beforeEach(() => {
    stored = new Map();
    root = { dataset: {} };
    metas = { scheme: { content: 'light dark' }, colors: [{ content: '#ffffff', dataset: { default: '#ffffff' } }, { content: '#101828', dataset: { default: '#101828' } }] };
    globalThis.localStorage = { getItem: (key) => stored.get(key) ?? null, setItem: (key, value) => stored.set(key, value), removeItem: (key) => stored.delete(key) };
    globalThis.document = {
        documentElement: root,
        querySelector: () => metas.scheme,
        querySelectorAll: (selector) => (selector.includes('theme-color') ? metas.colors : []),
    };
});

test('a chosen theme is kept and applied to the page and the browser bar', () => {
    chooseTheme('dark');

    assert.equal(currentTheme(), 'dark');
    assert.equal(root.dataset.theme, 'dark');
    assert.equal(metas.scheme.content, 'dark');
    assert.deepEqual(metas.colors.map(({ content }) => content), ['#101828', '#101828']);
});

test('going back to the device setting forgets the choice', () => {
    chooseTheme('light');
    chooseTheme('device');

    assert.equal(stored.size, 0);
    assert.equal(currentTheme(), 'device');
    assert.equal(root.dataset.theme, undefined);
    assert.equal(metas.scheme.content, 'light dark');
    assert.deepEqual(metas.colors.map(({ content }) => content), ['#ffffff', '#101828']);
});

test('blocked storage still changes this page', () => {
    globalThis.localStorage.setItem = () => {
        throw new Error('blocked');
    };

    chooseTheme('dark');

    assert.equal(root.dataset.theme, 'dark');
});
