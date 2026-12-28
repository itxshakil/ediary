import assert from 'node:assert/strict';
import { beforeEach, mock, test } from 'node:test';

import { http } from '../../resources/js/modules/http.js';

const answer = (status, body) => {
    globalThis.fetch = mock.fn(async () => new Response(body === undefined ? null : JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } }));
};
const sent = () => fetch.mock.calls[0].arguments;

beforeEach(() => {
    globalThis.document = { cookie: 'theme=dark; XSRF-TOKEN=abc%3D%3D; other=1' };
});

test('sends JSON with the token Laravel checks, and reads the answer', async () => {
    answer(200, { liked: true });

    assert.deepEqual(await http.post('/like', { a: 1 }), { data: { liked: true } });

    const [url, { method, headers, body }] = sent();
    assert.deepEqual([url, method, body], ['/like', 'POST', '{"a":1}']);
    assert.equal(headers['X-XSRF-TOKEN'], 'abc==');
    assert.equal(headers.Accept, 'application/json');
    assert.equal(headers['Content-Type'], 'application/json');
});

test('a file upload keeps the type the browser gives it', async () => {
    answer(200, 'path.png');
    const form = new FormData();

    await http.post('/avatar', form);

    assert.equal(sent()[1].body, form);
    assert.equal(sent()[1].headers['Content-Type'], undefined);
});

test('an empty answer is fine', async () => {
    answer(204);

    assert.deepEqual(await http.delete('/settings/push', { endpoint: 'x' }), { data: null });
    assert.equal(sent()[1].method, 'DELETE');
});

test('a refusal is an error that carries the status and the reasons', async () => {
    answer(422, { errors: { name: ['Too long.'] } });

    await assert.rejects(http.post('/profile', {}), (error) => {
        assert.deepEqual(error.response, { status: 422, data: { errors: { name: ['Too long.'] } } });
        return true;
    });
});

test('an error page instead of JSON is still reported with its status', async () => {
    globalThis.fetch = async () => new Response('<h1>Oops</h1>', { status: 500 });

    await assert.rejects(http.get('/x'), (error) => error.response.status === 500 && error.response.data === null);
});

test('a request can be called off', async () => {
    answer(200, {});
    const { signal } = new AbortController();

    await http.get('/options', { signal });

    assert.equal(sent()[1].signal, signal);
});
