import assert from 'node:assert/strict';
import { beforeEach, mock, test } from 'node:test';

import { initFollow } from '../../resources/js/modules/follow.js';
import { initLikes } from '../../resources/js/modules/like.js';

const element = (attributes = {}, children = {}) => ({
    hidden: false,
    textContent: '',
    focus: mock.fn(),
    getAttribute: (name) => attributes[name] ?? null,
    setAttribute: (name, value) => (attributes[name] = value),
    hasAttribute: (name) => name in attributes,
    removeAttribute: (name) => delete attributes[name],
    querySelector: (selector) => children[selector],
});

let listener;
let followers;
const region = null;
let messages;

beforeEach(() => {
    followers = { textContent: ' 1,000 ' };
    messages = [];
    mock.method(console, 'error', () => {});
    // Without a toast region, toast() reports through console.info.
    mock.method(console, 'info', (message) => messages.push(message));
    globalThis.window = { axios: { post: mock.fn() } };
    globalThis.document = {
        addEventListener: (type, fn) => (listener = fn),
        getElementById: () => region,
        querySelector: () => followers,
    };
});

function likeButton() {
    const count = { textContent: '4' };
    const button = element({ 'aria-pressed': 'false' }, { '[data-like-count]': count });
    button.dataset = { likeUrl: '/diary/1/like' };
    return { button, count, click: () => listener({ target: { closest: () => button } }) };
}

test('a like shows before the server answers, then takes the saved count', async () => {
    initLikes();
    const { button, count, click } = likeButton();
    window.axios.post.mock.mockImplementation(async () => ({ data: { liked: true, likes_count: 9 } }));

    const saved = click();
    assert.equal(button.getAttribute('aria-pressed'), 'true');
    assert.equal(count.textContent, 5);

    await saved;
    assert.equal(count.textContent, 9);
});

test('a failed like is undone and says so', async () => {
    initLikes();
    const { button, count, click } = likeButton();
    window.axios.post.mock.mockImplementation(async () => Promise.reject(new Error('offline')));

    await click();

    assert.equal(button.getAttribute('aria-pressed'), 'false');
    assert.equal(count.textContent, 4);
    assert.match(messages[0], /could not be saved/);
});

test('a double click sends one request', async () => {
    initLikes();
    const { click } = likeButton();
    window.axios.post.mock.mockImplementation(async () => ({ data: { liked: true, likes_count: 5 } }));

    await Promise.all([click(), click()]);

    assert.equal(window.axios.post.mock.callCount(), 1);
});

function followButtons({ accepted = false } = {}) {
    const follow = element({ 'data-follow': '' });
    const label = { textContent: accepted ? 'Following' : 'Requested' };
    const unfollow = element({ 'data-unfollow': '' }, { '[data-follow-label]': label });
    follow.hidden = accepted;
    unfollow.hidden = !accepted;
    const wrapper = element({}, { '[data-follow]': follow, '[data-unfollow]': unfollow });
    wrapper.dataset = { followUrl: '/follow/sam', ...(accepted && { accepted: '' }) };
    follow.closest = unfollow.closest = () => wrapper;
    return { follow, unfollow, label, click: (button) => listener({ target: { closest: () => button } }) };
}

test('asking to follow swaps the button and keeps focus, without counting as a follower yet', async () => {
    initFollow();
    const { follow, unfollow, click } = followButtons();
    window.axios.post.mock.mockImplementation(async () => ({}));

    await click(follow);
    assert.deepEqual([follow.hidden, unfollow.hidden], [true, false]);
    assert.equal(unfollow.focus.mock.callCount(), 1);
    assert.equal(followers.textContent, ' 1,000 ');

    await click(unfollow);
    assert.deepEqual([follow.hidden, unfollow.hidden], [false, true]);
    assert.equal(followers.textContent, ' 1,000 ');
});

test('unfollowing lowers the count, and following again is a new request', async () => {
    initFollow();
    const { follow, unfollow, label, click } = followButtons({ accepted: true });
    window.axios.post.mock.mockImplementation(async () => ({}));

    await click(unfollow);
    assert.equal(followers.textContent, '999');

    await click(follow);
    assert.equal(label.textContent, 'Requested');
    assert.equal(followers.textContent, '999');
});

test('a failed follow leaves the button and count alone and says so', async () => {
    initFollow();
    const { follow, click } = followButtons();
    window.axios.post.mock.mockImplementation(async () => Promise.reject(new Error('offline')));

    await click(follow);

    assert.equal(follow.hidden, false);
    assert.equal(followers.textContent, ' 1,000 ');
    assert.match(messages[0], /could not be saved/);
});
