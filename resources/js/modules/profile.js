import { setBusy } from './busy-button.js';
import { http } from './http.js';
import { toast } from './toast.js';

function initDetails(profile) {
    const find = (name) => profile.querySelector(`[data-profile-${name}]`);
    const [view, edit, save] = ['view', 'edit', 'save'].map(find);
    const fields = ['name', 'bio'].map((key) => {
        const input = find(`${key}-input`);
        return { key, input, shown: find(key), error: find(`${key}-error`), saved: input.value };
    });

    const showErrors = (errors = {}) =>
        fields.forEach(({ key, input, error }) => {
            error.textContent = errors[key]?.[0] ?? '';
            error.hidden = !errors[key];
            input.setAttribute('aria-invalid', String(Boolean(errors[key])));
        });

    const setEditing = (editing) => {
        view.hidden = editing;
        edit.hidden = !editing;
        (editing ? fields[0].input : find('edit-button')).focus();
    };

    find('edit-button').addEventListener('click', () => setEditing(true));

    find('cancel').addEventListener('click', () => {
        fields.forEach((field) => (field.input.value = field.saved));
        showErrors();
        setEditing(false);
    });

    edit.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (save.getAttribute('aria-busy') === 'true') return;

        setBusy(save, true);
        try {
            const values = Object.fromEntries(fields.map(({ key, input }) => [key, input.value]));
            await http.post(edit.action, values);

            fields.forEach((field) => {
                field.saved = values[field.key];
                field.shown.textContent = field.saved || field.shown.dataset.empty || '';
            });
            showErrors();
            setEditing(false);
            toast({ type: 'success', message: 'Profile updated successfully!' });
        } catch (error) {
            const errors = error.response?.data?.errors;
            showErrors(errors);
            if (!errors) {
                console.error('Failed to update the profile:', error);
                toast({ type: 'error', message: 'Your profile could not be saved. Please try again.' });
            }
        } finally {
            setBusy(save, false);
        }
    });
}

function initAvatar(frame) {
    const photo = frame.querySelector('img');
    const input = frame.querySelector('input[type="file"]');
    const status = frame.querySelector('[role="status"]');

    input.addEventListener('change', async () => {
        const [file] = input.files;
        if (!file) return;

        const form = new FormData();
        form.append('image', file);

        // The old photo gives way to a skeleton, and the new one fades in once it is ready to paint.
        frame.setAttribute('aria-busy', 'true');
        input.disabled = true;
        status.textContent = 'Uploading your photo…';
        try {
            await http.post(frame.dataset.avatarUrl, form);
            photo.src = URL.createObjectURL(file);
            // A saved photo this browser can't preview still counts as saved.
            await photo.decode().catch((error) => console.warn('Could not preview the new photo:', error));
            toast({ type: 'success', message: 'Profile picture updated!' });
        } catch (error) {
            console.error('Failed to upload the photo:', error);
            toast({
                type: 'error',
                message: error.response?.data?.errors?.image?.[0] ?? 'Your photo could not be uploaded. Please try again.',
            });
        } finally {
            frame.removeAttribute('aria-busy');
            input.disabled = false;
            input.value = '';
            status.textContent = '';
        }
    });
}

/** The owner's controls on their own profile page. */
export function initProfile() {
    document.querySelectorAll('[data-profile]').forEach(initDetails);
    document.querySelectorAll('[data-avatar-url]').forEach(initAvatar);
}
