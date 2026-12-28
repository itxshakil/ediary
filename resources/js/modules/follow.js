import { http } from './http.js';
import { toast } from './toast.js';

/**
 * A [data-follow-url] wrapper holds a Follow and a Requested/Following button; only one shows at a time.
 * data-accepted marks a follow the writer has accepted, which is the only kind that is counted.
 */
export function initFollow() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-follow], [data-unfollow]');
        const wrapper = button?.closest('[data-follow-url]');
        if (!wrapper || wrapper.getAttribute('aria-busy') === 'true') return;

        const following = button.hasAttribute('data-follow');

        // The endpoint toggles, so a second click while waiting would undo the first.
        wrapper.setAttribute('aria-busy', 'true');
        try {
            await http.post(wrapper.dataset.followUrl);

            const other = wrapper.querySelector(following ? '[data-unfollow]' : '[data-follow]');
            button.hidden = true;
            other.hidden = false;
            other.focus();

            if (!following && wrapper.dataset.accepted !== undefined) {
                const count = document.querySelector('[data-follower-count]');
                count.textContent = (Number(count.textContent.replace(/\D/g, '')) - 1).toLocaleString('en-US');
                delete wrapper.dataset.accepted;
                button.querySelector('[data-follow-label]').textContent = 'Requested';
            }
        } catch (error) {
            console.error('Failed to update the follow:', error);
            toast({ type: 'error', message: 'That could not be saved. Please try again.' });
        } finally {
            wrapper.removeAttribute('aria-busy');
        }
    });
}
