/**
 * Native <dialog> modals (PRD 7.9.5). The browser handles focus trapping,
 * Escape and focus restore; this module adds short enter/exit transitions,
 * backdrop click and data-attribute wiring.
 */
const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function openDialog(dialog, trigger = null) {
    if (!dialog || dialog.open) return;

    dialog.dispatchEvent(new CustomEvent('ff:open', { bubbles: true, detail: { trigger } }));
    dialog.showModal();

    const target = dialog.querySelector('[data-autofocus]');
    if (target) target.focus({ preventScroll: true });
}

export function closeDialog(dialog) {
    if (!dialog || !dialog.open || dialog.classList.contains('is-closing')) return;

    if (reducedMotion()) {
        dialog.close();
        return;
    }

    let finished = false;
    const finish = () => {
        if (finished) return;
        finished = true;
        dialog.classList.remove('is-closing');
        dialog.close();
    };

    dialog.classList.add('is-closing');
    dialog.addEventListener('animationend', finish, { once: true });
    setTimeout(finish, 220); // safety net if animationend never fires
}

export function initDialogs() {
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-dialog-open]');

        if (opener) {
            event.preventDefault();
            openDialog(document.getElementById(opener.dataset.dialogOpen), opener);
            return;
        }

        const closer = event.target.closest('[data-dialog-close]');
        if (closer) closeDialog(closer.closest('dialog'));
    });

    document.querySelectorAll('dialog.ff-dialog').forEach((dialog) => {
        // Escape: run the exit transition instead of closing instantly.
        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            closeDialog(dialog);
        });

        // Backdrop click closes, but not when a text selection merely ends outside the panel.
        let pressedOnBackdrop = false;
        dialog.addEventListener('pointerdown', (event) => {
            pressedOnBackdrop = event.target === dialog;
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog && pressedOnBackdrop) closeDialog(dialog);
            pressedOnBackdrop = false;
        });

        if (dialog.hasAttribute('data-open-on-load')) openDialog(dialog);
    });
}
