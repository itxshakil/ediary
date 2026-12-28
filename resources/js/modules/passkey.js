import { setBusy } from './busy-button.js';
import { http } from './http.js';
import { toast } from './toast.js';

const supported = () => typeof window.PublicKeyCredential?.parseRequestOptionsFromJSON === 'function' && typeof window.PublicKeyCredential.parseCreationOptionsFromJSON === 'function';

/** What went wrong, for people to act on, or null when they simply changed their mind. */
export function problemWith(error) {
    // Closing the browser's window, letting it time out, and starting over all look like this.
    if (error.name === 'NotAllowedError' || error.name === 'AbortError') return null;
    if (error.name === 'InvalidStateError') return 'This device already has a passkey for your account.';

    const { status, data } = error.response ?? {};
    if (status === 422) return Object.values(data.errors ?? {})[0]?.[0] ?? data.message;
    if (status === 429) return data.message;

    return 'That did not work. Please try again.';
}

const KINDS = [
    [/iPhone/, 'iPhone'],
    [/iPad/, 'iPad'],
    [/Android/, 'Android'],
    [/Macintosh/, 'Mac'],
    [/Windows/, 'Windows computer'],
    [/Linux|CrOS/, 'Computer'],
];

/** The model a phone reports about itself. Only Chromium browsers on Android do; it is never guessed. */
async function reportedModel({ userAgentData }) {
    try {
        return (await userAgentData?.getHighEntropyValues(['model']))?.model ?? '';
    } catch (error) {
        console.debug('The browser keeps the model to itself:', error);
        return '';
    }
}

/** A name people will recognise in their list, such as "Pixel 6", "iPhone" or "Mac". */
export async function deviceName(agent) {
    const kind = KINDS.find(([pattern]) => pattern.test(agent.userAgent))?.[1] ?? 'My device';
    const model = await reportedModel(agent);
    if (model === '') return kind;

    // "Pixel 6" says it all; a code such as "SM-S911B" needs a hint.
    return /^\p{L}{3,} /u.test(model) ? model : `${kind} (${model})`;
}

/** A passkey made by scanning a code or on a security key isn't on this device, so it can't have its name. */
export function nameFor(attachment, typed, suggested) {
    return attachment === 'cross-platform' && typed === suggested ? 'Another device' : typed;
}

function report(error) {
    const problem = problemWith(error);
    if (problem === null) return;

    console.error('Passkey problem:', error);
    toast({ type: 'error', message: problem });
}

let waiting = null;

/** Lets the browser pick a passkey for these server options and sends its answer; the server says where to go. */
async function answer(url, { mediation, extra = () => ({}) } = {}) {
    // Only one request can be open, so a tap on the button replaces the autofill one.
    waiting?.abort();
    waiting = new AbortController();
    const { signal } = waiting;

    const { data } = await http.get(`${url}/options`, { signal });
    const publicKey = PublicKeyCredential.parseRequestOptionsFromJSON(data.options);
    const credential = await navigator.credentials.get({ publicKey, mediation, signal });

    try {
        const response = await http.post(url, { credential: credential.toJSON(), ...extra() });
        window.location.assign(response.data.redirect);
    } catch (error) {
        // Tells the password manager to stop offering a passkey we no longer know.
        if (error.response?.status === 422) forget(credential.id);
        throw error;
    }
}

function forget(credentialId) {
    PublicKeyCredential.signalUnknownCredential?.({ rpId: window.location.hostname, credentialId }).catch((error) => console.debug('Could not tell the password manager:', error));
}

function setupButton(button, url, options) {
    button.hidden = false;
    button.addEventListener('click', async () => {
        setBusy(button, true);
        try {
            await answer(url, options);
        } catch (error) {
            setBusy(button, false);
            report(error);
        }
    });
}

async function initLogin() {
    const button = document.querySelector('[data-passkey-login]');
    if (!button) return;

    const form = button.closest('[data-passkey-area]').querySelector('form');
    const extra = () => ({ remember: form.elements.namedItem('remember').checked, timezone: form.elements.namedItem('timezone').value });
    setupButton(button, '/passkeys/login', { extra });

    // Passkeys also show up among the suggestions of the username field.
    if (!(await PublicKeyCredential.isConditionalMediationAvailable?.())) return;
    try {
        await answer('/passkeys/login', { mediation: 'conditional', extra });
    } catch (error) {
        // Nobody asked for the suggestions, so a server that can't be reached isn't worth a message.
        if (error.response?.status === 422) {
            report(error);
        } else {
            console.debug('Passkey suggestions ended:', error);
        }
    }
}

async function initManagement() {
    const page = document.querySelector('[data-passkeys]');
    if (!page) return;

    const form = page.querySelector('[data-passkey-add]');
    form.hidden = !supported();
    page.querySelector('[data-passkey-unsupported]').hidden = supported();
    const name = form.elements.namedItem('name');
    let suggested = '';

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = event.submitter ?? form.querySelector('[type="submit"]');
        setBusy(button, true);
        try {
            const { data } = await http.get('/user/passkeys/options');
            const publicKey = PublicKeyCredential.parseCreationOptionsFromJSON(data.options);
            const credential = await navigator.credentials.create({ publicKey });
            await http.post('/user/passkeys', { name: nameFor(credential.authenticatorAttachment, name.value, suggested), credential: credential.toJSON() });
            window.location.reload();
        } catch (error) {
            setBusy(button, false);
            // The password was confirmed too long ago: loading the page again asks for it.
            if (error.response?.status === 423) {
                window.location.reload();
            } else {
                report(error);
            }
        }
    });

    page.addEventListener('submit', ({ target }) => target.dataset.passkeyId && supported() && forget(target.dataset.passkeyId));

    suggested = await deviceName(navigator);
    // Someone may have started typing meanwhile.
    if (name.value === '') name.value = suggested;
}

export function initPasskeys() {
    initManagement();
    if (!supported()) return;

    initLogin();
    const confirm = document.querySelector('[data-passkey-confirm]');
    if (confirm) setupButton(confirm, '/passkeys/confirm');
}
