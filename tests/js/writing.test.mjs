import assert from 'node:assert/strict';
import { beforeEach, test } from 'node:test';

import { scrollNeeded } from '../../resources/js/modules/caret.js';
import { readDraft, saveDraft, saveEdit, takeEdit } from '../../resources/js/modules/draft.js';
import { countWords } from '../../resources/js/modules/focus-mode.js';
import { nudgeFor, topicOf } from '../../resources/js/modules/nudges.js';
import { placeStarter } from '../../resources/js/modules/starters.js';

beforeEach(() => {
    const stored = new Map();
    globalThis.localStorage = { getItem: (key) => stored.get(key) ?? null, setItem: (key, value) => stored.set(key, String(value)), removeItem: (key) => stored.delete(key) };
    globalThis.document = { body: { dataset: { signedIn: '1' } } };
});

test('the line being written stays between the top and the buttons', () => {
    const room = { top: 70, bottom: 324 };
    assert.equal(scrollNeeded({ top: 200, bottom: 228 }, room), 0);
    assert.equal(scrollNeeded({ top: 300, bottom: 328 }, room), 4);
    assert.equal(scrollNeeded({ top: 40, bottom: 68 }, room), -30);
});

test('in focus mode the line stays near the middle', () => {
    assert.equal(scrollNeeded({ top: 500, bottom: 528 }, { top: 0, bottom: 800 }, { centre: true }), 114);
});

test('a draft keeps the mood, tags, day and readers too', () => {
    for (const [field, value] of Object.entries({ entry: 'Text', mood: 'calm', tags: 'a, b', privacy: 'public', written_on: '2026-12-22' })) saveDraft(field, value);

    assert.deepEqual(['mood', 'tags', 'privacy', 'written_on'].map(readDraft), ['calm', 'a, b', 'public', '2026-12-22']);
});

test('changes to an entry come back whole', () => {
    saveEdit('/diaries/4', { title: 'T', entry: 'E', mood: 'sad', tags: 'x', privacy: 'private' });

    assert.deepEqual(takeEdit('/diaries/4'), { title: 'T', entry: 'E', mood: 'sad', tags: 'x', privacy: 'private' });
});

test('words are counted in any script', () => {
    assert.equal(countWords(''), 0);
    assert.equal(countWords("  It's a\n\nlong   day. "), 4);
    assert.equal(countWords('आज का दिन'), 3);
});

const questions = { feeling: ['F1', 'F2'], people: ['P1'], future: ['T1'], open: ['O1', 'O2'] };

test('the question fits what was written last', () => {
    assert.equal(topicOf('I felt so nervous before the call'), 'feeling');
    assert.equal(topicOf('Had lunch with my sister'), 'people');
    assert.equal(topicOf('Tomorrow the exam starts'), 'future');
    assert.equal(topicOf('The river was high'), 'open');
    // Whole words only.
    assert.equal(topicOf('The madness of momentum'), 'open');
    // The latest paragraph decides.
    assert.equal(topicOf('I was sad.\n\nThen my brother called'), 'people');
});

test('a question is never asked twice, and none is better than a repeat', () => {
    const asked = new Set();
    const ask = () => nudgeFor('Had lunch with my sister', questions, asked);

    assert.deepEqual([ask(), ask(), ask(), ask()], ['P1', 'O1', 'O2', null]);
});

test('a starter opens an empty entry with the caret where writing begins', () => {
    assert.deepEqual(placeStarter('', '1. |\n2. '), { value: '1. \n2. ', caret: 3 });
});

test('a starter follows what is already there', () => {
    assert.deepEqual(placeStarter('Hello  \n', 'Dear |,'), { value: 'Hello\n\nDear ,', caret: 12 });
});
