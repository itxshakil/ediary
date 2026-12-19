import { toast } from './toast.js';

/** A [data-follow-url] wrapper holds a Follow and a Following button; only one shows at a time. */
export function initFollow() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-follow], [data-unfollow]');
        const wrapper = button?.closest('[data-follow-url]');
        if (!wrapper || wrapper.getAttribute('aria-busy') === 'true') return;

        const following = button.hasAttribute('data-follow');

        // The endpoint toggles, so a second click while waiting would undo the first.
        wrapper.setAttribute('aria-busy', 'true');
        try {
            await window.axios.post(wrapper.dataset.followUrl);

            const other = wrapper.querySelector(following ? '[data-unfollow]' : '[data-follow]');
            button.hidden = true;
            other.hidden = false;
            other.focus();

            const count = document.querySelector('[data-follower-count]');
            const total = Number(count.textContent.replace(/\D/g, '')) + (following ? 1 : -1);
            count.textContent = total.toLocaleString('en-US');
        } catch (error) {
            console.error('Failed to update the follow:', error);
            toast({ type: 'error', message: 'That could not be saved. Please try again.' });
        } finally {
            wrapper.removeAttribute('aria-busy');
        }
    });
}
