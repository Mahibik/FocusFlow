import { api } from './api.js';
import { confirmAction } from './confirm.js';
import { toast } from './toast.js';

/**
 * Task interactions shared by the Tasks page and the Dashboard list.
 * The UI updates immediately, the server stays the source of truth, and a
 * failed request puts the previous state back and says why (PRD 7.9.4).
 */
const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function paint(card, status) {
    card.dataset.status = status;
    card.classList.toggle('is-done', status === 'completed');

    const checkbox = card.querySelector('[data-task-toggle]');
    if (checkbox) checkbox.checked = status === 'completed';

    const select = card.querySelector('[data-task-status]');
    if (select) {
        select.value = status;
        select.dataset.status = status;
    }
}

function setLocked(card, locked) {
    card.querySelectorAll('[data-task-toggle], [data-task-status]').forEach((el) => {
        el.disabled = locked;
    });
}

async function changeStatus(card, status) {
    const previous = card.dataset.status;
    if (!card.dataset.statusUrl || status === previous) return;

    paint(card, status);
    setLocked(card, true);

    try {
        const result = await api(card.dataset.statusUrl, { method: 'PATCH', body: { status } });
        paint(card, result.status);
        toast(result.completed ? 'Task completed.' : `Marked ${result.label.toLowerCase()}.`);
    } catch (error) {
        paint(card, previous);
        toast(error.message, 'error');
    } finally {
        setLocked(card, false);
    }
}

async function removeTask(card) {
    if (!card.dataset.deleteUrl) return;

    const ok = await confirmAction({
        title: 'Delete this task?',
        message: 'Its Pomodoro history stays in your reports.',
        confirmLabel: 'Delete task',
    });
    if (!ok) return;

    card.classList.add('is-busy');

    try {
        await api(card.dataset.deleteUrl, { method: 'DELETE' });
    } catch (error) {
        card.classList.remove('is-busy');
        toast(error.message, 'error');
        return;
    }

    // fade out only after the server confirmed the delete
    const list = card.parentElement;
    const finish = () => {
        card.remove();
        toast('Task deleted.');
        if (list && !list.querySelector('[data-task]')) window.location.reload();
    };

    if (reducedMotion()) {
        finish();
        return;
    }

    card.classList.add('is-removing');
    setTimeout(finish, 260);
}

export function initTasks() {
    document.addEventListener('change', (event) => {
        const toggle = event.target.closest('[data-task-toggle]');
        if (toggle) {
            const card = toggle.closest('[data-task]');
            if (card) changeStatus(card, toggle.checked ? 'completed' : 'pending');
            return;
        }

        const select = event.target.closest('[data-task-status]');
        if (select) {
            const card = select.closest('[data-task]');
            if (card) changeStatus(card, select.value);
        }
    });

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-task-delete]');
        if (!button) return;

        const card = button.closest('[data-task]');
        if (card) removeTask(card);
    });
}
