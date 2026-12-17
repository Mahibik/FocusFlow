/**
 * Form helpers:
 *  - one dialog form serves "create" and "edit" (filled from data attributes)
 *  - double-submit protection
 *  - filter selects that submit on change
 *  - timezone detection, goal unit labels, settings reset
 */
const FORM = 'form[data-resource-form]';

function setField(form, name, value) {
    const field = form.elements[name];
    if (!field) return;

    if (field instanceof RadioNodeList) {
        field.value = value ?? '';
    } else if (field.type === 'checkbox') {
        field.checked = Boolean(value);
    } else {
        field.value = value ?? '';
    }
}

function clearErrors(form) {
    form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
    form.querySelectorAll('[data-server-error]').forEach((el) => el.remove());
}

function prepareResourceForm(dialog, trigger) {
    const form = dialog.querySelector(FORM);
    if (!form || !trigger) return;

    const editing = trigger.dataset.mode === 'edit';
    const method = form.querySelector('input[name="_method"]');
    const editId = form.querySelector('input[name="_edit_id"]');

    clearErrors(form);
    form.reset();

    if (editing) {
        form.action = trigger.dataset.action;
        if (method) {
            method.disabled = false;
            method.value = form.dataset.editMethod || 'PATCH';
        }
        if (editId) editId.value = trigger.dataset.editId || '';

        const values = JSON.parse(trigger.dataset.edit || '{}');
        Object.entries(values).forEach(([name, value]) => setField(form, name, value));
    } else {
        form.action = form.dataset.createAction;
        if (method) method.disabled = true;
        if (editId) editId.value = '';

        const defaults = JSON.parse(trigger.dataset.fill || '{}');
        Object.entries(defaults).forEach(([name, value]) => setField(form, name, value));
    }

    const title = dialog.querySelector('[data-dialog-title]');
    if (title) title.textContent = editing ? form.dataset.titleEdit : form.dataset.titleCreate;

    const submit = form.querySelector('[data-submit-label]');
    if (submit) submit.textContent = editing ? form.dataset.submitEdit : form.dataset.submitCreate;

    form.dispatchEvent(new CustomEvent('ff:filled', { bubbles: true }));
}

function syncGoalUnit(form) {
    const type = form.querySelector('[data-goal-type]');
    if (!type) return;

    const minutes = type.value === 'focus_minutes';
    form.querySelectorAll('[data-goal-unit]').forEach((el) => {
        el.textContent = minutes ? 'minutes of focus' : 'tasks completed';
    });
}

function ymd(date) {
    return `${date.getUTCFullYear()}-${String(date.getUTCMonth() + 1).padStart(2, '0')}-${String(date.getUTCDate()).padStart(2, '0')}`;
}

export function initForms() {
    // create/edit dialogs
    document.addEventListener('ff:open', (event) => {
        prepareResourceForm(event.target, event.detail?.trigger);
    });

    // double-submit protection
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.hasAttribute('data-no-busy')) return;

        const button = event.submitter || form.querySelector('[type="submit"]');
        if (button) {
            button.classList.add('is-busy');
            button.setAttribute('aria-disabled', 'true');
        }
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        document.querySelectorAll('.is-busy[type="submit"]').forEach((el) => {
            el.classList.remove('is-busy');
            el.removeAttribute('aria-disabled');
        });
    });

    // filter selects submit on change
    document.addEventListener('change', (event) => {
        const field = event.target.closest('[data-autosubmit]');
        if (field?.form) field.form.requestSubmit();

        const goalType = event.target.closest('[data-goal-type]');
        if (goalType?.form) syncGoalUnit(goalType.form);
    });

    document.addEventListener('ff:filled', (event) => syncGoalUnit(event.target));
    document.querySelectorAll('form').forEach(syncGoalUnit);

    // timezone detection on registration
    document.querySelectorAll('input[data-timezone]').forEach((input) => {
        try {
            const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
            if (zone && !input.value) input.value = zone;
        } catch {
            // keep the server default
        }
    });

    // settings: restore PRD defaults
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-reset-defaults]');
        if (!button) return;

        const defaults = JSON.parse(button.dataset.defaults || '{}');
        const form = button.closest('form');
        Object.entries(defaults).forEach(([name, value]) => setField(form, name, value));
    });

    // goals: quick date ranges
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-range]');
        if (!button) return;

        const form = button.closest('form');
        const today = button.dataset.today; // already in the user's timezone
        if (!form || !today) return;

        const [y, m, d] = today.split('-').map(Number);
        const start = new Date(Date.UTC(y, m - 1, d));
        let end = new Date(start);

        if (button.dataset.range === 'week') {
            const weekday = (start.getUTCDay() + 6) % 7; // Monday = 0
            start.setUTCDate(start.getUTCDate() - weekday);
            end = new Date(start);
            end.setUTCDate(end.getUTCDate() + 6);
        } else if (button.dataset.range === 'month') {
            start.setUTCDate(1);
            end = new Date(Date.UTC(y, m, 0));
        }

        setField(form, 'start_date', ymd(start));
        setField(form, 'end_date', ymd(end));
    });
}
