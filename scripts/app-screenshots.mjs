// Takes the pictures shown when someone installs the app and on the home page, from the demo diary.
// Use a throwaway database, never one with people's entries:
//
//   DB_DATABASE=/tmp/demo.sqlite php artisan migrate --force
//   DB_DATABASE=/tmp/demo.sqlite php artisan db:seed --class=DemoSeeder --force
//   BASE_URL=<that copy> npm run app:screenshots
//
// Then update "sizes" in public/manifest.webmanifest if they changed; ServiceWorkerTest checks them.

import { mkdirSync, writeFileSync } from 'node:fs';
import path from 'node:path';

import { BASE, connect, evaluate, open, quit, send, signIn, sleep } from './lib/chrome.mjs';

process.env.E2E_USERNAME = 'demo-writer';
process.env.E2E_PASSWORD = 'demo-password';

const OUT = path.resolve(process.argv[2] ?? 'public/images/app');
const PHONE = { width: 390, height: 844, deviceScaleFactor: 2, mobile: true };
const DESKTOP = { width: 1280, height: 800, deviceScaleFactor: 1.5, mobile: false };

const WRITE = `(async () => {
    const entry = document.querySelector('#entry');
    entry.focus();
    document.querySelector('#title').value = 'First snow';
    entry.value = 'Woke up to a white garden. We drank cocoa by the window and nobody looked at a clock all morning.';
    entry.dispatchEvent(new Event('input', { bubbles: true }));
    document.querySelector('[name=mood][value=calm]').click();
    entry.blur();
})()`;

const SHOTS = [
    { name: 'journal', page: '/home', view: PHONE },
    { name: 'journal-dark', page: '/home', view: PHONE, scheme: 'dark' },
    { name: 'write', page: '/diaries/create', view: PHONE, before: WRITE },
    { name: 'write-dark', page: '/diaries/create', view: PHONE, before: WRITE, scheme: 'dark' },
    { name: 'stats', page: '/diary/stats', view: PHONE },
    { name: 'stats-dark', page: '/diary/stats', view: PHONE, scheme: 'dark' },
    { name: 'desktop-journal', page: '/home', view: DESKTOP },
    { name: 'desktop-stats', page: '/diary/stats', view: DESKTOP },
];

// A picture of the app itself: no debug bar, no install offer, nothing half-way through an animation.
const QUIET = `*, *::before, *::after { animation: none !important; transition: none !important; caret-color: transparent !important; }
    .phpdebugbar, [data-install-prompt] { display: none !important; }`;

try {
    mkdirSync(OUT, { recursive: true });
    await connect();
    await send('Page.enable');
    if (!(await signIn())) throw new Error(`Could not sign in as the demo writer on ${BASE}. Was DemoSeeder run there?`);

    for (const { name, page, view, before, scheme = 'light' } of SHOTS) {
        await send('Emulation.setDeviceMetricsOverride', view);
        await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: scheme }, { name: 'prefers-reduced-motion', value: 'reduce' }] });
        // The draft from the picture before must not come back in this one.
        await evaluate('localStorage.clear()');
        await open(`${BASE}${page}`);
        await evaluate(`document.head.append(Object.assign(document.createElement('style'), { textContent: ${JSON.stringify(QUIET)} }))`);
        if (before) await evaluate(before);
        await sleep(300);

        const { data } = await send('Page.captureScreenshot', { format: 'webp', quality: 86 });
        writeFileSync(path.join(OUT, `${name}.webp`), Buffer.from(data, 'base64'));
        console.log(`${name}.webp ${view.width * view.deviceScaleFactor}x${view.height * view.deviceScaleFactor}`);
    }
} finally {
    await quit();
}
