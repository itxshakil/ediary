import assert from 'node:assert/strict';
import { test } from 'node:test';

import { fitToQuota, toPoints } from '../../resources/js/modules/look-back.js';

test('bullets and blank lines are removed, the words are kept', () => {
    assert.deepEqual(toPoints('* Slept badly\n- Long walks - twice\n\n1. Called home\n2026 plans'), [
        'Slept badly',
        'Long walks - twice',
        'Called home',
        '2026 plans',
    ]);
});

test('text that is too long loses its end, where the oldest entries are', async () => {
    const model = { inputQuota: 100, measureInputUsage: async (text) => 10 + text.length };

    assert.equal(await fitToQuota(model, 'short'), 'short');

    const fitted = await fitToQuota(model, `newest${'x'.repeat(5000)}`);
    assert.ok(fitted.startsWith('newest'));
    assert.ok((await model.measureInputUsage(fitted)) <= 100);
});
