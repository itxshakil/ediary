import { http } from './http.js';
import { toast } from './toast.js';

const ENDPOINT = '/settings/push';
/** A browser's first sign-up with its push service can take many seconds. */
const PATIENCE = 30_000;

export const pushSupported = () => 'PushManager' in window && 'Notification' in window && Boolean(navigator.serviceWorker);

/** The server's public key travels as URL-safe base64; browsers want bytes. */
export function toKey(base64) {
    const text = atob(base64.replaceAll('-', '+').replaceAll('_', '/'));
    return Uint8Array.from(text, (character) => character.charCodeAt(0));
}

export function subscriptionBody(subscription) {
    const { endpoint, keys } = subscription.toJSON();
    return { endpoint, keys, encoding: 'aes128gcm' };
}

async function currentSubscription() {
    const registration = await navigator.serviceWorker?.getRegistration?.();
    return (await registration?.pushManager?.getSubscription()) ?? null;
}

/** Waits for a subscription, but not forever; one that arrives after we gave up is cancelled. */
export function subscribeWithin(ms, subscribe) {
    let gaveUp = false;
    const subscribing = subscribe();
    subscribing.then((subscription) => gaveUp && subscription.unsubscribe()).catch((error) => console.debug('Push sign-up ended:', error));

    return Promise.race([
        subscribing,
        new Promise((resolve, reject) => {
            setTimeout(() => {
                gaveUp = true;
                reject(new Error('The push service did not answer.'));
            }, ms);
        }),
    ]);
}

/** Asks for permission and signs this browser up; says whether that worked. Must follow a tap. */
export async function startPush(key) {
    if ((await Notification.requestPermission()) !== 'granted') {
        toast({ type: 'warning', title: 'Notifications are blocked', message: "Allow them for this site in your browser's settings." });
        return false;
    }

    let subscription;
    try {
        const registration = await navigator.serviceWorker.ready;
        subscription = await subscribeWithin(PATIENCE, () =>
            registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toKey(key) }),
        );
        await http.post(ENDPOINT, subscriptionBody(subscription));
    } catch (error) {
        console.error('Could not turn on reminders:', error);
        await subscription?.unsubscribe();
        toast({ type: 'error', message: 'Reminders could not be turned on. Please try again.' });
        return false;
    }

    toast({ type: 'success', message: "This device will remind you on days you haven't written." });
    return true;
}

/** Signs this browser off, also when the server can't be reached: it drops dead devices by itself. */
export async function stopPush() {
    if (!('PushManager' in window)) return;

    const subscription = await currentSubscription();
    if (!subscription) return;

    try {
        await http.delete(ENDPOINT, { endpoint: subscription.endpoint });
    } catch (error) {
        console.warn('The server still has this device:', error);
    }
    await subscription.unsubscribe();
}

/** The switch for this device in Settings. */
export async function initPushSwitch() {
    const row = document.querySelector('[data-push-row]');
    if (!row || !pushSupported()) return;

    const input = row.querySelector('input');
    try {
        input.checked = Notification.permission === 'granted' && (await currentSubscription()) !== null;
    } catch (error) {
        console.error('Could not check reminders on this device:', error);
        return;
    }
    row.hidden = false;

    const status = row.querySelector('[role="status"]');
    input.addEventListener('change', async () => {
        input.disabled = true;
        status.textContent = input.checked ? 'Turning on…' : 'Turning off…';
        if (input.checked) {
            input.checked = await startPush(row.dataset.pushKey);
        } else {
            await stopPush();
        }
        input.disabled = false;
        status.textContent = '';
    });
}
