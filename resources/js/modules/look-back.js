// Chrome and Edge on some computers can summarise text with a model that runs on the device itself.
const OPTIONS = {
    type: 'key-points',
    format: 'plain-text',
    length: 'short',
    expectedInputLanguages: ['en'],
    outputLanguage: 'en',
    sharedContext: 'Private diary entries by one person, newest first. The summary is for the writer, looking back.',
};

const READING = 'Reading your last 30 days. This can take a minute…';

/** The newest entries that fit: they come first, so cutting the end drops the oldest. */
export async function fitToQuota(summarizer, text) {
    let usage = await summarizer.measureInputUsage(text);
    while (usage > summarizer.inputQuota) {
        text = text.slice(0, Math.floor((text.length * summarizer.inputQuota * 0.95) / usage));
        usage = await summarizer.measureInputUsage(text);
    }

    return text;
}

/** One string per key point, without its bullet. */
export const toPoints = (summary) =>
    summary
        .split('\n')
        .map((line) => line.replace(/^\s*(?:[*•-]|\d+[.)])\s+/, '').trim())
        .filter(Boolean);

async function fetchEntries(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
    if (!response.ok) throw new Error(`Loading recent entries failed: ${response.status}`);

    return (await response.json()).entries;
}

const asText = (entries) =>
    entries.map(({ date, title, entry }) => [date, title, entry].filter(Boolean).join('\n')).join('\n\n');

async function lookBack(section) {
    const button = section.querySelector('[data-look-back-start]');
    const status = section.querySelector('[role="status"]');
    const list = section.querySelector('ul');
    let summarizer;

    button.disabled = true;
    list.replaceChildren();
    status.textContent = READING;

    try {
        // The model may only be created straight after a click, so it can't wait for the entries.
        const [model, entries] = await Promise.allSettled([
            Summarizer.create({
                ...OPTIONS,
                monitor: (download) =>
                    download.addEventListener('downloadprogress', ({ loaded }) => {
                        status.textContent = loaded < 1
                            ? `Getting your browser's model ready: ${Math.round(loaded * 100)}%`
                            : READING;
                    }),
            }),
            fetchEntries(section.dataset.lookBack),
        ]);
        summarizer = model.value;
        const failed = [model, entries].find(({ status }) => status === 'rejected');
        if (failed) throw failed.reason;

        const text = await fitToQuota(summarizer, asText(entries.value));
        const points = toPoints(await summarizer.summarize(text));
        if (points.length === 0) throw new Error('The summary was empty.');

        // As text, never as HTML: the words come from entries and a model.
        list.replaceChildren(
            ...points.map((point) => Object.assign(document.createElement('li'), { textContent: point })),
        );
        status.textContent = 'Made on this device and not saved. It can get things wrong.';
    } catch (error) {
        console.error('Looking back failed:', error);
        status.textContent = "Your browser couldn't do this right now. Please try again later.";
    } finally {
        summarizer?.destroy();
        button.disabled = false;
    }
}

/** Shows the [data-look-back] card only where the browser can summarise on the device. */
export async function initLookBack() {
    const section = document.querySelector('[data-look-back]');
    if (!section || !('Summarizer' in window)) return;

    try {
        const availability = await Summarizer.availability(OPTIONS);
        if (availability === 'unavailable') return;

        section.querySelector('[data-look-back-download]').hidden = availability === 'available';
    } catch (error) {
        console.error('Checking for on-device summaries failed:', error);
        return;
    }

    section.querySelector('[data-look-back-start]').addEventListener('click', () => lookBack(section));
    section.hidden = false;
}
