import { typeInto } from './caret.js';
import { countWords } from './focus-mode.js';

const PAUSE = 6000;
/** Someone who has only just started doesn't need a question yet. */
const ENOUGH_WORDS = 12;
const OFF = 'nudges_off';

const TOPICS = {
    feeling: /\b(feel|feeling|felt|happy|sad|angry|anxious|nervous|afraid|scared|tired|lonely|proud|excited|worried|stressed|upset|calm|grateful|hurt|love|hate|cried|crying)\b/i,
    people: /\b(mom|mum|mother|dad|father|parents|brother|sister|friend|friends|wife|husband|partner|girlfriend|boyfriend|son|daughter|kids|family|grandma|grandpa|colleague|boss|teacher|he|she|they)\b/i,
    future: /\b(tomorrow|next|soon|plan|plans|planning|want to|hope|hoping|goal|will|going to)\b/i,
};

/** What the latest paragraph is about, judged by a few words, here in the browser. */
export function topicOf(text) {
    const latest = text.trim().split(/\n\s*\n/).pop();
    return Object.keys(TOPICS).find((topic) => TOPICS[topic].test(latest)) ?? 'open';
}

/** A question that hasn't been asked for this entry, or null. */
export function nudgeFor(text, questions, asked) {
    const question = [...questions[topicOf(text)], ...questions.open].find((candidate) => !asked.has(candidate)) ?? null;
    if (question !== null) asked.add(question);
    return question;
}

const today = () => new Date().toDateString();

function isOff() {
    try {
        return localStorage.getItem(OFF) === today();
    } catch {
        return false;
    }
}

function setupNudges(form) {
    const entry = form.elements.namedItem('entry');
    const box = form.querySelector('[data-nudge]');
    const text = box.querySelector('[data-nudge-text]');
    const questions = JSON.parse(form.dataset.nudges);
    const asked = new Set();
    let timer = null;
    let answeredAt = 0;

    const hide = () => (box.hidden = true);

    const offer = () => {
        const words = countWords(entry.value);
        const atEnd = entry.selectionStart === entry.value.length;
        const busy = form.querySelector(':popover-open, [data-dictate-target][aria-pressed="true"]');
        if (isOff() || busy || !atEnd || document.activeElement !== entry || words < answeredAt + ENOUGH_WORDS) return;

        const question = nudgeFor(entry.value, questions, asked);
        if (question === null) return;
        text.textContent = question;
        box.hidden = false;
        // Another one only after something was written in between.
        answeredAt = words;
    };

    entry.addEventListener('input', ({ isTrusted }) => {
        hide();
        clearTimeout(timer);
        if (isTrusted) timer = setTimeout(offer, PAUSE);
    });
    box.querySelector('[data-nudge-use]').addEventListener('click', () => {
        const end = entry.value.trimEnd().length;
        typeInto(entry, end, entry.value.length, `\n\n${text.textContent}\n`);
        hide();
    });
    box.querySelector('[data-nudge-off]').addEventListener('click', () => {
        try {
            localStorage.setItem(OFF, today());
        } catch {
            // Without storage it stays away for this page only.
            questions.open = [];
        }
        clearTimeout(timer);
        hide();
        entry.focus();
    });
    form.addEventListener('entry-form:reset', () => {
        asked.clear();
        answeredAt = 0;
        hide();
    });
}

export function initNudges() {
    document.querySelectorAll('form[data-nudges]').forEach(setupNudges);
}
