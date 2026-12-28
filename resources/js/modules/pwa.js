import { track } from './analytics.js';

const DAY = 24 * 60 * 60 * 1000;

/** What the prompt says for each kind of offer; installing is what the page says by default. */
const OFFERS = {
    ios: { body: 'Tap Share, then Add to Home Screen.', action: '' },
    reminder: { title: 'Get an evening reminder', body: 'A notification on this device.', action: 'Turn on' },
};

let deferredPrompt = null;

const now = () => Date.now();
const isIOS = () => /iphone|ipad|ipod/i.test(navigator.userAgent);
const isStandalone = () => window.navigator.standalone === true || window.matchMedia('(display-mode: standalone)').matches;
const canRemind = () => 'Notification' in window && Notification.permission === 'default' && 'periodicSync' in (window.ServiceWorkerRegistration?.prototype ?? {});

/** What the banner can truthfully offer on this device, or null. */
export function bannerFor({ ios, standalone, canInstall, canRemind }) {
    if (standalone) return canRemind ? 'reminder' : null;
    if (canInstall) return 'install';
    return ios ? 'ios' : null;
}

const currentBanner = () =>
    bannerFor({ ios: isIOS(), standalone: isStandalone(), canInstall: deferredPrompt !== null, canRemind: canRemind() });

/**
 * Asks the browser to wake the worker about once a day for an evening reminder (see
 * service-worker.js). Only installed apps that allowed notifications get it; email reminders
 * are the dependable channel for everyone else.
 */
async function registerDailyReminder() {
    if (!('serviceWorker' in navigator) || !('Notification' in window) || Notification.permission !== 'granted') {
        return;
    }

    const registration = await navigator.serviceWorker.ready;
    if (!('periodicSync' in registration)) {
        return;
    }

    try {
        const status = await navigator.permissions.query({ name: 'periodic-background-sync' });
        if (status.state === 'granted') {
            await registration.periodicSync.register('daily-reminder', { minInterval: DAY });
        }
    } catch (error) {
        console.warn('Could not schedule the daily reminder:', error);
    }
}

const promptElement = () => document.querySelector('[data-install-prompt]');

/** The row in Settings is there whenever installing is possible; the prompt on the Journal is shown once. */
function showOffers() {
    const kind = currentBanner();
    const row = document.querySelector('[data-install-row]');
    if (row) row.hidden = kind !== 'install';

    const prompt = promptElement();
    if (!prompt) return;

    // Someone who has saved an entry is the likeliest to want the app.
    const interested = Number(localStorage.getItem('pwa:entry_count') || 0) >= 1;
    const dismissed = localStorage.getItem('pwa:banner_dismissed') !== null;
    if (kind === null || !interested || dismissed) {
        prompt.hidden = true;
        return;
    }

    const offer = OFFERS[kind];
    if (offer) {
        if (offer.title) prompt.querySelector('[data-install-title]').textContent = offer.title;
        prompt.querySelector('[data-install-body]').textContent = offer.body;
        const action = prompt.querySelector('[data-install-action]');
        action.hidden = offer.action === '';
        action.textContent = offer.action;
    }
    if (prompt.hidden) track('pwa_banner_shown', { kind });
    prompt.hidden = false;
}

async function showNotificationPrompt() {
    if (!('Notification' in window)) {
        return;
    }

    const lastAsk = Number(localStorage.getItem('pwa:notif_asked') || 0);

    if (Notification.permission === 'default' && now() - lastAsk > 7 * DAY) {
        localStorage.setItem('pwa:notif_asked', String(now()));

        try {
            const permission = await Notification.requestPermission();
            track('notification_permission', { permission });

            if (permission === 'granted') {
                await registerDailyReminder();
            }
        } catch {
            // Ignore prompt failures.
        }

        return;
    }

    if (Notification.permission === 'granted') {
        await registerDailyReminder();
    }
}

function incrementEntryCount() {
    const count = Number(localStorage.getItem('pwa:entry_count') || 0) + 1;
    localStorage.setItem('pwa:entry_count', String(count));
}

async function act() {
    track('pwa_banner_clicked');

    if (deferredPrompt) {
        deferredPrompt.prompt();
        const { outcome } = await deferredPrompt.userChoice;
        track(outcome === 'accepted' ? 'pwa_install_accepted' : 'pwa_install_rejected');
        // The browser's prompt works only once.
        deferredPrompt = null;
    } else {
        await showNotificationPrompt();
    }

    showOffers();
}

export function initPwaExperience() {
    registerDailyReminder();

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event;
        showOffers();
    });
    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        showOffers();
    });

    document.addEventListener('click', ({ target }) => {
        if (target.closest('[data-install-action]')) act();
        if (target.closest('[data-install-dismiss]')) {
            localStorage.setItem('pwa:banner_dismissed', String(now()));
            track('pwa_banner_dismissed');
            showOffers();
        }
    });

    // New entries only: the edit form is data-entry-form="edit".
    document.querySelectorAll('form[data-entry-form=""]').forEach((form) => form.addEventListener('submit', incrementEntryCount));

    showOffers();
}
