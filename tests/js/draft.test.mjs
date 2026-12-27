import assert from 'node:assert/strict';
import { beforeEach, test } from 'node:test';

import { clearDraft, hasDraft, readDraft, saveDraft, saveEdit, settleSaved, takeEdit } from '../../resources/js/modules/draft.js';
import { currentWriter, forgetWriter, rememberWriter } from '../../resources/js/modules/writer.js';

const page = (dataset = {}) => (globalThis.document = { body: { dataset } });

beforeEach(() => {
    const stored = new Map();
    globalThis.localStorage = {
        getItem: (key) => stored.get(key) ?? null,
        setItem: (key, value) => stored.set(key, String(value)),
        removeItem: (key) => stored.delete(key),
    };
    page({ signedIn: '1' });
});

test('a draft stays until the server says the entry was saved', () => {
    saveDraft('entry', 'Long entry');

    page();
    settleSaved();
    page({ signedIn: '1' });
    assert.equal(readDraft('entry'), 'Long entry');

    page({ signedIn: '1', entrySaved: 'new' });
    settleSaved();
    assert.equal(hasDraft(), false);
});

test('a draft is only shown to the person who wrote it', () => {
    saveDraft('title', 'Private title');
    saveDraft('entry', 'Private words');

    page({ signedIn: '2' });
    assert.equal(readDraft('entry'), '');
    saveDraft('entry', 'Mine');
    assert.deepEqual([readDraft('title'), readDraft('entry')], ['', 'Mine']);

    page();
    assert.equal(hasDraft(), false);
});

test('what a guest wrote waits for their new account', () => {
    page();
    saveDraft('entry', 'Before signing up');

    page({ signedIn: '7' });
    assert.equal(readDraft('entry'), 'Before signing up');
});

test('edits sent while signed out come back once, for the same entry and writer', () => {
    saveEdit('/diaries/4', { title: 'T', entry: 'Edited' });

    assert.equal(takeEdit('/diaries/5'), null);
    page({ signedIn: '2' });
    assert.equal(takeEdit('/diaries/4'), null);
    page({ signedIn: '1' });
    assert.deepEqual(takeEdit('/diaries/4'), { title: 'T', entry: 'Edited' });
    assert.equal(takeEdit('/diaries/4'), null);
});

test('saving an edit clears the edit but not a new entry in progress', () => {
    saveDraft('entry', 'New one');
    saveEdit('/diaries/4', { title: '', entry: 'Edited' });

    page({ signedIn: '1', entrySaved: 'edit' });
    settleSaved();

    assert.equal(takeEdit('/diaries/4'), null);
    assert.equal(readDraft('entry'), 'New one');
});

test('the offline page knows the last writer until they log out', () => {
    rememberWriter();
    page({ offlinePage: '' });
    assert.equal(currentWriter(), '1');

    page();
    assert.equal(currentWriter(), undefined);

    forgetWriter();
    page({ offlinePage: '' });
    assert.equal(currentWriter(), undefined);
});

test('clearing removes every kept text', () => {
    saveDraft('entry', 'A');
    saveEdit('/diaries/4', { title: '', entry: 'B' });
    clearDraft();

    assert.equal(hasDraft(), false);
    assert.equal(takeEdit('/diaries/4'), null);
});
