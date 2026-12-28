// Drives a local headless Chrome over the DevTools protocol, so the screenshot scripts need no npm dependencies.
//
// Env: BASE_URL (default http://ediary.test), CHROME_PATH, and E2E_USERNAME (username or email) / E2E_PASSWORD to sign in.

import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';

export const BASE = process.env.BASE_URL ?? 'http://ediary.test';
const CHROME = process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const PORT = 9400 + Math.floor(Math.random() * 500);

export const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

const profile = mkdtempSync(path.join(tmpdir(), 'ediary-ui-'));
const chrome = spawn(CHROME, [
    '--headless=new', `--remote-debugging-port=${PORT}`, `--user-data-dir=${profile}`, '--hide-scrollbars',
    '--no-first-run', '--no-default-browser-check', `--unsafely-treat-insecure-origin-as-secure=${BASE}`, 'about:blank',
], { stdio: 'ignore' });

let socket;
let nextId = 1;
const pending = new Map();

export function send(method, params = {}) {
    const id = nextId++;
    socket.send(JSON.stringify({ id, method, params }));
    return new Promise((resolve, reject) => pending.set(id, (msg) => (msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result))));
}

export async function evaluate(expression) {
    const result = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (result.exceptionDetails) {
        throw new Error(result.exceptionDetails.exception?.description ?? 'evaluate failed');
    }
    return result.result.value;
}

export async function connect() {
    for (let attempt = 0; attempt < 50; attempt++) {
        try {
            const targets = await (await fetch(`http://127.0.0.1:${PORT}/json`)).json();
            const page = targets.find((target) => target.type === 'page');
            if (page) {
                socket = new WebSocket(page.webSocketDebuggerUrl);
                await new Promise((resolve) => socket.addEventListener('open', resolve));
                socket.addEventListener('message', (event) => {
                    const msg = JSON.parse(event.data);
                    pending.get(msg.id)?.(msg);
                    pending.delete(msg.id);
                });
                return;
            }
        } catch {
            // Chrome is still starting.
        }
        await sleep(200);
    }
    throw new Error('Could not connect to Chrome');
}

export async function open(url) {
    await send('Page.navigate', { url });
    await evaluate(`new Promise((resolve) => document.readyState === 'complete' ? resolve() : addEventListener('load', resolve))`);
    await evaluate(`document.fonts.ready.then(() => true)`);
    await sleep(300);
}

export async function signIn() {
    await open(`${BASE}/login`);
    await evaluate(`(() => {
        document.querySelector('[name=login]').value = ${JSON.stringify(process.env.E2E_USERNAME)};
        document.querySelector('[name=password]').value = ${JSON.stringify(process.env.E2E_PASSWORD)};
        document.querySelector('[name=password]').form.submit();
    })()`);
    await sleep(2500);
    return (await evaluate('location.pathname')) !== '/login';
}

export async function quit() {
    socket?.close();
    chrome.kill();
    await sleep(300);
    rmSync(profile, { recursive: true, force: true, maxRetries: 5 });
}
