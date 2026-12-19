import assert from 'node:assert/strict';
import { mock, test } from 'node:test';

import { transitionWithin } from '../../resources/js/modules/tag-editor.js';

const motion = (reduced) => (globalThis.window = { matchMedia: () => ({ matches: reduced }) });

test('browsers without element transitions update straight away', () => {
    motion(false);
    const update = mock.fn();
    transitionWithin({}, update);
    assert.equal(update.mock.callCount(), 1);
});

test('reduced motion skips the transition but not the update', () => {
    motion(true);
    const startViewTransition = mock.fn();
    const update = mock.fn();
    transitionWithin({ startViewTransition }, update);
    assert.equal(startViewTransition.mock.callCount(), 0);
    assert.equal(update.mock.callCount(), 1);
});

test('supporting browsers run the update inside the transition', () => {
    motion(false);
    const update = mock.fn();
    const startViewTransition = mock.fn((fn) => (fn(), { finished: Promise.resolve() }));
    transitionWithin({ startViewTransition }, update);
    assert.equal(startViewTransition.mock.callCount(), 1);
    assert.equal(update.mock.callCount(), 1);
});
