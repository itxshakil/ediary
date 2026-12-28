import { numberIn, roll } from './motion.js';
import { http } from './http.js';
import { toast } from './toast.js';

const pending = new WeakSet();

function show(button, liked, count) {
    button.setAttribute('aria-pressed', String(liked));
    roll(button.querySelector('[data-like-count]'), count);
}

/**
 * Buttons with data-like-url like or unlike that entry; aria-pressed holds the state and fills
 * the heart. The change shows straight away and is undone if it can't be saved.
 */
export function initLikes() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-like-url]');
        if (!button || pending.has(button)) return;

        const wasLiked = button.getAttribute('aria-pressed') === 'true';
        const count = numberIn(button.querySelector('[data-like-count]'));

        pending.add(button);
        show(button, !wasLiked, count + (wasLiked ? -1 : 1));
        try {
            const { data } = await http.post(button.dataset.likeUrl);
            show(button, data.liked, data.likes_count);
        } catch (error) {
            console.error('Failed to update the like:', error);
            show(button, wasLiked, count);
            toast({ type: 'error', message: 'Your like could not be saved. Please try again.' });
        } finally {
            pending.delete(button);
        }
    });
}
