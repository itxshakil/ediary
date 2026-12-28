import { offlineStore } from './offline-store.js';

const FIRST_WORDS = 60;

const label = ({ title, entry }) => title || (entry.length > FIRST_WORDS ? `${entry.slice(0, FIRST_WORDS)}…` : entry);

/** An installed app shows on its icon how many entries still have to be sent. */
function showOnIcon(count) {
    const done = count > 0 ? navigator.setAppBadge?.(count) : navigator.clearAppBadge?.();
    done?.catch((error) => console.debug('The app icon has no badge here:', error));
}

/** The [data-waiting-entries] list: what was written offline and hasn't reached the server yet. */
export function initWaitingEntries() {
    const section = document.querySelector('[data-waiting-entries]');
    if (!section) return;

    const list = section.querySelector('[data-waiting-list]');
    const template = section.querySelector('template');
    const dialog = section.querySelector('[data-waiting-dialog]');
    const retry = section.querySelector('[data-waiting-retry]');
    let removing = null;

    const row = (record) => {
        const item = template.content.firstElementChild.cloneNode(true);
        const error = item.querySelector('[data-waiting-error]');
        const remove = item.querySelector('[data-waiting-remove]');

        // As text, never as HTML: these are the writer's words.
        item.querySelector('[data-waiting-title]').textContent = label(record);
        item.querySelector('[data-waiting-text]').textContent = record.entry;
        error.textContent = record.error ?? '';
        error.hidden = !record.error;
        item.querySelector('details').open = Boolean(record.error);
        remove.setAttribute('aria-label', `Remove ${label(record)}`);
        remove.addEventListener('click', () => {
            removing = record.id;
            dialog.returnValue = '';
            dialog.showModal();
        });

        return item;
    };

    const show = async () => {
        try {
            const records = await offlineStore.pending();
            list.replaceChildren(...records.map(row));
            section.hidden = records.length === 0;
            showOnIcon(records.length);
        } catch (error) {
            console.error('Could not read the waiting entries:', error);
        }
    };

    dialog.addEventListener('close', async () => {
        if (dialog.returnValue === 'remove') await offlineStore.remove(removing);
    });
    // The offline page can't send anything, and it reloads by itself when the connection is back.
    retry.hidden = document.body.dataset.offlinePage !== undefined;
    retry.addEventListener('click', () => offlineStore.sync({ retryRefused: true }));
    document.addEventListener('waiting-entries:change', show);
    show();
}
