import assert from 'node:assert/strict';
import { beforeEach, mock, test } from 'node:test';

import { saveExport } from '../../resources/js/modules/save-export.js';

const CONTENT = '[{"entry":"Snow"}]';
let messages;
let disk;
let link;
let downloads;

const refuse = (name) => async () => {
    throw new DOMException('', name);
};

/** A file someone picked: like the browser's, it only changes once everything is written. */
function picked(before = null, { write } = {}) {
    disk = before ?? '';
    return {
        name: 'ediary.json',
        getFile: async () => new Blob([disk]),
        remove: mock.fn(async () => (disk = null)),
        createWritable: async () => {
            let pending = '';
            return { write: write ?? (async (blob) => (pending = await blob.text())), close: async () => (disk = pending), abort: async () => {} };
        },
    };
}

function device({ picker, share, touch = false } = {}) {
    globalThis.window = { matchMedia: () => ({ matches: touch }), ...(picker && { showSaveFilePicker: mock.fn(picker) }) };
    Object.defineProperty(globalThis, 'navigator', { configurable: true, value: share ? { share: mock.fn(share), canShare: () => true } : {} });
}

beforeEach(() => {
    messages = [];
    downloads = [];
    link = { href: 'https://ediary.test/diary/export?format=json', dataset: { saveAs: 'ediary-2026-12-28.json' }, setAttribute: () => {}, removeAttribute: () => {} };
    globalThis.document = { getElementById: () => null, createElement: () => ({ click() { downloads.push(this.download); }, remove() {} }), body: { append: () => {} } };
    globalThis.fetch = mock.fn(async () => new Response(CONTENT, { headers: { 'Content-Type': 'application/json' } }));
    URL.createObjectURL = () => 'blob:x';
    URL.revokeObjectURL = () => {};
    console.info = (message) => messages.push(message);
    console.error = () => {};
    console.warn = () => {};
});

test('an ordinary browser just follows the link', () => {
    device();
    assert.equal(saveExport(link), null);
    device({ share: async () => {} });
    assert.equal(saveExport(link), null, 'sharing is for phones');
});

test('it is saved where the writer chose', async () => {
    const file = picked();
    device({ picker: async () => file });
    await saveExport(link);

    assert.equal(window.showSaveFilePicker.mock.calls[0].arguments[0].suggestedName, 'ediary-2026-12-28.json');
    assert.equal(disk, CONTENT);
    assert.match(messages[0], /success.*ediary\.json/);
});

test('cancelling says nothing and fetches nothing', async () => {
    device({ picker: refuse('AbortError') });
    await saveExport(link);

    assert.deepEqual([messages, fetch.mock.callCount()], [[], 0]);
});

test('a failed export leaves no empty file behind', async () => {
    const file = picked();
    device({ picker: async () => file });
    fetch.mock.mockImplementation(async () => new Response('', { status: 500 }));
    await saveExport(link);

    assert.equal(disk, null);
    assert.match(messages[0], /error/);
});

test('an older backup survives when replacing it fails', async () => {
    const file = picked('the old backup', { write: refuse('QuotaExceededError') });
    device({ picker: async () => file });
    await saveExport(link);

    assert.equal(disk, 'the old backup');
    assert.match(messages[0], /space/);
});

test('a sign-in page is not mistaken for an export', async () => {
    const file = picked();
    device({ picker: async () => file });
    fetch.mock.mockImplementation(async () => Object.defineProperty(new Response('<html>'), 'redirected', { value: true }));
    await saveExport(link);

    assert.equal(disk, null);
    assert.match(messages[0], /error/);
});

test('a phone without a file picker gets the share sheet', async () => {
    device({ share: async () => {}, touch: true });
    await saveExport(link);

    const [file] = navigator.share.mock.calls[0].arguments[0].files;
    assert.deepEqual([file.name, await file.text()], ['ediary-2026-12-28.json', CONTENT]);

    device({ share: refuse('AbortError'), touch: true });
    await saveExport(link);
    assert.deepEqual([messages, downloads], [[], []]);
});

test('when the share sheet refuses the file it is downloaded instead', async () => {
    device({ share: refuse('NotAllowedError'), touch: true });
    await saveExport(link);

    assert.deepEqual(downloads, ['ediary-2026-12-28.json']);
});
