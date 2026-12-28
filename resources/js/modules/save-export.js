import { setBusy } from './busy-button.js';
import { toast } from './toast.js';

const cancelled = (error) => error.name === 'AbortError';

async function fetchExport(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    // Signed out in the meantime, it would be the login page.
    if (!response.ok || response.redirected) throw new Error(`The export answered ${response.status}`);

    return response.blob();
}

function explain(error) {
    console.error('Could not save the export:', error);
    const message =
        {
            QuotaExceededError: "There isn't enough space there. Choose another place.",
            NotAllowedError: "Ediary isn't allowed to save there. Choose another place.",
            NoModificationAllowedError: 'That file is in use. Close it or choose another name.',
        }[error.name] ?? 'Your entries could not be exported. Check your connection and try again.';
    toast({ type: 'error', message });
}

/** An empty file could be taken for a backup. One that was there before keeps its content. */
async function removeIfEmpty(file) {
    try {
        if ((await file.getFile()).size === 0) await file.remove?.();
    } catch (error) {
        console.warn('An empty file may be left behind:', error);
    }
}

async function saveWithPicker(link) {
    const name = link.dataset.saveAs;
    let file;
    try {
        // Before fetching: the browser only opens it right after a tap.
        file = await window.showSaveFilePicker({ suggestedName: name });
    } catch (error) {
        if (cancelled(error)) return;
        console.warn('The browser would not ask where to save:', error);
        window.location.assign(link.href);
        return;
    }

    setBusy(link, true);
    let writing;
    try {
        const content = await fetchExport(link.href);
        writing = await file.createWritable();
        await writing.write(content);
        await writing.close();
        toast({ type: 'success', message: `Saved as ${file.name}.` });
    } catch (error) {
        await writing?.abort().catch((reason) => console.warn('The save was already over:', reason));
        await removeIfEmpty(file);
        explain(error);
    } finally {
        setBusy(link, false);
    }
}

function download(file) {
    const link = document.createElement('a');
    link.href = URL.createObjectURL(file);
    link.download = file.name;
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 60_000).unref?.();
}

async function saveWithShareSheet(link) {
    setBusy(link, true);
    try {
        const content = await fetchExport(link.href);
        const file = new File([content], link.dataset.saveAs, { type: content.type });
        try {
            await navigator.share({ files: [file] });
        } catch (error) {
            // Some browsers don't share this kind of file, or the export took too long after the tap.
            if (!cancelled(error)) download(file);
        }
    } catch (error) {
        explain(error);
    } finally {
        setBusy(link, false);
    }
}

const canShareFiles = () =>
    window.matchMedia('(pointer: coarse)').matches && Boolean(navigator.canShare?.({ files: [new File(['[]'], 'ediary.json', { type: 'application/json' })] }));

/** Asks where an export should go. Returns null where the browser can't, and the link works by itself. */
export function saveExport(link) {
    if ('showSaveFilePicker' in window) return saveWithPicker(link);
    if (canShareFiles()) return saveWithShareSheet(link);

    return null;
}

/** Links with data-save-as="<file name>". */
export function initSaveExport() {
    document.querySelectorAll('a[data-save-as]').forEach((link) =>
        link.addEventListener('click', (event) => {
            // Opening it in a new tab, or a second tap while it is busy.
            if (event.ctrlKey || event.metaKey || event.shiftKey) return;
            if (link.getAttribute('aria-busy') === 'true' || saveExport(link) !== null) event.preventDefault();
        }),
    );
}
