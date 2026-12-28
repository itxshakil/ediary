import { numberIn, roll } from './motion.js';

const ENTRY_PAGE = /^\/(?:diaries\/(\d+)\/edit|diary\/public\/(\d+))$/;

const entryIn = (url) => url && new URL(url).pathname.match(ENTRY_PAGE)?.slice(1).find(Boolean);

/** Gives one card the name the entry's own page uses, so the browser grows one into the other. */
function nameCard(id, transition) {
    const card = id && document.querySelector(`[data-entry-id="${id}"]`);
    if (!card) return;

    card.style.viewTransitionName = 'entry';
    transition.finished.finally(() => (card.style.viewTransitionName = ''));
}

export function initPageTransitions() {
    window.addEventListener('pageswap', ({ viewTransition, activation }) => viewTransition && nameCard(entryIn(activation?.entry?.url), viewTransition));
    window.addEventListener('pagereveal', ({ viewTransition }) => viewTransition && nameCard(entryIn(window.navigation?.activation?.from?.url), viewTransition));
}

/** Today's first entry adds a day: the streak rolls up from what this browser showed before. */
export function initStreak() {
    const streak = document.querySelector('[data-streak]');
    if (!streak) return;

    const now = numberIn(streak);
    const before = Number(sessionStorage.getItem('streak') ?? now);
    sessionStorage.setItem('streak', now);
    if (document.body.dataset.entrySaved !== 'new' || before >= now) return;

    streak.textContent = before;
    roll(streak, now);
}
