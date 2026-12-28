// Captures full-page screenshots of key pages at mobile and desktop widths in light and dark
// mode, and fails when any page scrolls horizontally. Drives a local Chrome over the DevTools
// protocol, so it needs no npm dependencies.
//
//   node scripts/ui-screenshots.mjs [outDir]
//
// Env: BASE_URL (default http://ediary.test), CHROME_PATH, and E2E_USERNAME (username or email) / E2E_PASSWORD
// to also capture signed-in pages. Use a local test account only.

import { mkdirSync, writeFileSync } from 'node:fs';
import path from 'node:path';

import { BASE, connect, evaluate, open, quit, send, signIn, sleep } from './lib/chrome.mjs';

const OUT = path.resolve(process.argv[2] ?? 'storage/app/ui-screenshots');

const GUEST_PAGES = ['/', '/about', '/faq', '/security', '/for-students', '/blog', '/blogs/how-to-keep-a-study-journal', '/blogs/how-to-start-writing-a-diary', '/blogs/diary-entry-examples', '/journal-prompts', '/journal-prompts/gratitude', '/mood-journal', '/voice-journal', '/private-diary', '/contact', '/login', '/register'];
const AUTH_PAGES = ['/home', '/diaries', '/diaries/create', '/diary/stats', '/settings'];
const VIEWPORTS = [
    { name: 'mobile', width: 390, height: 844, mobile: true },
    { name: 'desktop', width: 1280, height: 800, mobile: false },
];
const SCHEMES = ['light', 'dark'];

// Freeze anything that would make two runs of the same page render differently.
const STABILISE_CSS = `*, *::before, *::after { animation: none !important; transition: none !important; caret-color: transparent !important; }
    #phpdebugbar, .phpdebugbar { display: none !important; }
    body:has(.phpdebugbar) { padding-bottom: 0 !important; }`;

async function capture(page, viewport, scheme) {
    await send('Emulation.setDeviceMetricsOverride', { width: viewport.width, height: viewport.height, deviceScaleFactor: 1, mobile: viewport.mobile });
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: scheme }] });
    await open(`${BASE}${page}`);
    await evaluate(`(() => { const s = document.createElement('style'); s.textContent = ${JSON.stringify(STABILISE_CSS)}; document.head.append(s); })()`);
    await sleep(200);

    const overflow = await evaluate(`document.documentElement.scrollWidth - document.documentElement.clientWidth`);
    const { cssContentSize } = await send('Page.getLayoutMetrics');
    const shot = await send('Page.captureScreenshot', {
        format: 'png',
        captureBeyondViewport: true,
        clip: { x: 0, y: 0, width: viewport.width, height: Math.ceil(cssContentSize.height), scale: 1 },
    });

    const slug = page === '/' ? 'home-page' : page.slice(1).replaceAll('/', '-');
    writeFileSync(path.join(OUT, `${slug}--${viewport.name}--${scheme}.png`), Buffer.from(shot.data, 'base64'));

    return overflow > 0 ? `${page} (${viewport.name}, ${scheme}) overflows by ${overflow}px` : null;
}

const problems = [];

try {
    mkdirSync(OUT, { recursive: true });
    await connect();
    await send('Page.enable');
    await send('Runtime.enable');

    const pages = [...GUEST_PAGES];
    if (process.env.E2E_USERNAME && process.env.E2E_PASSWORD) {
        await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 800, deviceScaleFactor: 1, mobile: false });
        if (await signIn()) {
            pages.push(...AUTH_PAGES);
            pages.splice(pages.indexOf('/login'), 2);
        } else {
            problems.push('Sign-in failed; captured guest pages only');
        }
    }

    for (const page of pages) {
        for (const viewport of VIEWPORTS) {
            for (const scheme of SCHEMES) {
                const problem = await capture(page, viewport, scheme);
                if (problem) problems.push(problem);
            }
        }
    }

    console.log(`Saved ${pages.length * VIEWPORTS.length * SCHEMES.length} screenshots to ${path.relative(process.cwd(), OUT) || OUT}`);
} finally {
    await quit();
}

if (problems.length > 0) {
    console.error(`\n${problems.length} problem(s):\n- ${problems.join('\n- ')}`);
    process.exit(1);
}
