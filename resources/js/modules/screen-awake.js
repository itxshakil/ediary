/** Long enough to think; after that an open diary shouldn't stay lit on a table. */
const PAUSE = 5 * 60_000;

/** Keeps the screen on while someone writes in this field. */
export function keepScreenOn(entry) {
    let lock = null;
    let asking = false;
    let writing = false;
    let timer;

    const letSleep = () => {
        writing = false;
        clearTimeout(timer);
        lock?.release();
        lock = null;
    };

    const stayOn = async () => {
        writing = true;
        clearTimeout(timer);
        timer = setTimeout(letSleep, PAUSE);
        if (lock || asking) return;

        asking = true;
        try {
            const given = await navigator.wakeLock.request('screen');
            if (writing) {
                lock = given;
                // The browser lets go by itself when the page is hidden.
                given.addEventListener('release', () => {
                    if (lock === given) lock = null;
                });
            } else {
                given.release();
            }
        } catch (error) {
            // Refused, for example with a low battery.
            console.debug('The screen may sleep while writing:', error);
        } finally {
            asking = false;
        }
    };

    entry.addEventListener('focus', stayOn);
    entry.addEventListener('input', stayOn);
    entry.addEventListener('blur', letSleep);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && document.activeElement === entry) stayOn();
    });

    // The entry page puts the cursor there before this runs.
    if (document.activeElement === entry) stayOn();
}

export function initScreenAwake() {
    if (!('wakeLock' in navigator)) return;

    document.querySelectorAll('form[data-composer]').forEach((form) => keepScreenOn(form.elements.namedItem('entry') ?? form.querySelector('#entry')));
}
