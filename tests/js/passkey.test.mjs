import assert from 'node:assert/strict';
import { test } from 'node:test';

import { deviceName, nameFor, problemWith } from '../../resources/js/modules/passkey.js';

const named = (name) => Object.assign(new Error(name), { name });

test('changing your mind is not an error', () => {
    assert.equal(problemWith(named('NotAllowedError')), null);
    assert.equal(problemWith(named('AbortError')), null);
});

test('other problems say what to do', () => {
    assert.match(problemWith(named('InvalidStateError')), /already has a passkey/);
    assert.equal(problemWith({ response: { status: 422, data: { errors: { credential: ['Passkey not recognized.'] } } } }), 'Passkey not recognized.');
    assert.match(problemWith({ response: { status: 429, data: { message: 'Too many tries.' } } }), /Too many tries/);
    assert.match(problemWith(new TypeError('Network Error')), /try again/);
});

const agent = (userAgent, model) => ({ userAgent, ...(model !== undefined && { userAgentData: { getHighEntropyValues: async () => ({ model }) } }) });

test('a new passkey is named after the device', async () => {
    assert.equal(await deviceName(agent('Mozilla/5.0 (iPhone; CPU iPhone OS 18_4 like Mac OS X)')), 'iPhone');
    assert.equal(await deviceName(agent('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)', '')), 'Mac');
    assert.equal(await deviceName(agent('Mozilla/5.0 (Windows NT 10.0; Win64; x64)')), 'Windows computer');
    assert.equal(await deviceName(agent('Something else')), 'My device');
});

test('the model is named only when the phone itself reports it', async () => {
    const android = 'Mozilla/5.0 (Linux; Android 10; K)';

    assert.equal(await deviceName(agent(android, 'Pixel 6')), 'Pixel 6');
    assert.equal(await deviceName(agent(android, 'vivo 1920')), 'vivo 1920');
    // A code means little by itself, so it comes with what it is.
    assert.equal(await deviceName(agent(android, 'SM-S911B')), 'Android (SM-S911B)');
    assert.equal(await deviceName(agent(android, '')), 'Android');
    assert.equal(await deviceName(agent(android)), 'Android');

    const refuses = { userAgent: android, userAgentData: { getHighEntropyValues: async () => Promise.reject(new Error('NotAllowed')) } };
    assert.equal(await deviceName(refuses), 'Android');
});

test('a passkey saved on another device does not get the name of this one', () => {
    assert.equal(nameFor('platform', 'Pixel 6', 'Pixel 6'), 'Pixel 6');
    assert.equal(nameFor('cross-platform', 'Mac', 'Mac'), 'Another device');
    // What someone typed is theirs to decide.
    assert.equal(nameFor('cross-platform', 'Blue security key', 'Mac'), 'Blue security key');
    assert.equal(nameFor(null, 'Mac', 'Mac'), 'Mac');
});
