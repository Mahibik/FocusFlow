import { closeDialog, openDialog } from './dialog.js';

/**
 * Promise-based confirmation using the shared <dialog id="ff-confirm"> that
 * the layout renders. Resolves true only when the person confirms.
 */
export function confirmAction({
    title = 'Are you sure?',
    message = '',
    confirmLabel = 'Confirm',
    danger = true,
} = {}) {
    const dialog = document.getElementById('ff-confirm');

    if (!dialog) return Promise.resolve(window.confirm(message || title));

    dialog.querySelector('[data-confirm-title]').textContent = title;
    dialog.querySelector('[data-confirm-message]').textContent = message;

    const accept = dialog.querySelector('[data-confirm-accept]');
    accept.textContent = confirmLabel;
    accept.classList.toggle('ff-btn--danger-solid', danger);
    accept.classList.toggle('ff-btn--dark', !danger);

    return new Promise((resolve) => {
        let answer = false;

        const onAccept = () => {
            answer = true;
            closeDialog(dialog);
        };
        const onClose = () => {
            accept.removeEventListener('click', onAccept);
            resolve(answer);
        };

        accept.addEventListener('click', onAccept);
        dialog.addEventListener('close', onClose, { once: true });
        openDialog(dialog);
    });
}

/** <form data-confirm="Delete this goal?"> asks before submitting. */
export function initConfirmForms() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') return;

        event.preventDefault();

        const ok = await confirmAction({
            title: form.dataset.confirmTitle || 'Are you sure?',
            message: form.dataset.confirm,
            confirmLabel: form.dataset.confirmLabel || 'Delete',
        });

        if (ok) {
            form.dataset.confirmed = '1';
            form.requestSubmit(event.submitter ?? undefined);
        }
    });
}
