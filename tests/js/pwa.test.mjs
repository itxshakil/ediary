import assert from 'node:assert/strict';
import { test } from 'node:test';

import { bannerFor } from '../../resources/js/modules/pwa.js';

const device = (overrides) => bannerFor({ ios: false, standalone: false, canInstall: false, canRemind: false, ...overrides });

test('the install banner only shows where installing is possible', () => {
    assert.equal(device({ canInstall: true }), 'install');
    assert.equal(device({ ios: true }), 'ios');
    assert.equal(device({ canRemind: true }), null);
    assert.equal(device({}), null);
});

test('an installed app is offered reminders, never installing again', () => {
    assert.equal(device({ standalone: true, canInstall: true, canRemind: true }), 'reminder');
    assert.equal(device({ standalone: true, ios: true }), null);
});
