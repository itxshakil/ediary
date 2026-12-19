import { toast } from './toast.js';

/** Buttons with data-like-url like or unlike that entry; aria-pressed holds the current state. */
export function initLikes() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-like-url]');
        if (!button || button.getAttribute('aria-busy') === 'true') return;

        button.setAttribute('aria-busy', 'true');
        try {
            const { data } = await window.axios.post(button.dataset.likeUrl);
            button.setAttribute('aria-pressed', String(data.liked));
            button.querySelector('[data-like-icon]').textContent = data.liked ? '❤️' : '🤍';
            button.querySelector('[data-like-count]').textContent = data.likes_count;
        } catch (error) {
            console.error('Failed to update the like:', error);
            toast({ type: 'error', message: 'Your like could not be saved. Please try again.' });
        } finally {
            button.removeAttribute('aria-busy');
        }
    });
}
