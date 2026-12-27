import { clearDraft } from './draft.js';
import { clearCachedPagesWithin } from './logout.js';
import { offlineStore } from './offline-store.js';
import { forgetWriter } from './writer.js';

/** After an account is deleted, what that person left in this browser goes too. */
export async function initAccountDeleted() {
    const owner = document.body.dataset.accountDeleted;
    if (owner === undefined) return;

    clearDraft();
    forgetWriter();
    await clearCachedPagesWithin(1000);
    await offlineStore.forget(owner).catch((error) => console.error('Could not remove the waiting entries:', error));
}
