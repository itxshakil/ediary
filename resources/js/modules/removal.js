import { collapse, numberIn, roll } from './motion.js';
import { toast } from './toast.js';

/**
 * form[data-remove="message"] deletes its [data-removable] item in place: the item folds away once the
 * server agrees. data-remove-count names an element that counts such items. Without JS the form just posts.
 */
export function initRemovals() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches('form[data-remove]')) return;
        event.preventDefault();

        const item = form.removable ?? form.closest('[data-removable]');
        form.closest('[popover]')?.hidePopover?.();
        form.closest('dialog')?.close();

        try {
            const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(form) });
            if (!response.ok) throw new Error(`Deleting failed with ${response.status}`);
        } catch (error) {
            console.error('Could not delete:', error);
            toast({ type: 'error', message: 'It could not be deleted. Please try again.' });
            return;
        }

        const count = form.dataset.removeCount && document.querySelector(form.dataset.removeCount);
        if (count) roll(count, numberIn(count) - 1);
        toast({ type: 'success', message: form.dataset.remove });
        await collapse(item);
    });
}

/** The Delete button behind a swiped card asks in one dialog shared by the whole list. */
export function initEntryDeletion() {
    const dialog = document.getElementById('delete-entry-dialog');
    if (!dialog) return;

    const form = dialog.querySelector('form');
    document.addEventListener('click', ({ target }) => {
        const button = target.closest('[data-delete-entry]');
        if (button) {
            form.action = button.dataset.deleteEntry;
            form.removable = button.closest('[data-removable]');
            dialog.showModal();
        }
        if (target.closest('[data-dialog-close]')) dialog.close();
    });
    // Changing your mind puts the card back in place.
    dialog.addEventListener('close', () => form.removable?.scrollTo?.({ left: 0, behavior: 'smooth' }));
}
