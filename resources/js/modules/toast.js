const ICONS = {
    ok: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
    error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>',
};

const MAX_VISIBLE = 3;
const LIFETIME_MS = 4200;

export function toast(message, type = 'ok') {
    const host = document.getElementById('ff-toasts');
    if (!host || !message) return;

    while (host.children.length >= MAX_VISIBLE) host.firstElementChild.remove();

    const el = document.createElement('div');
    el.className = 'ff-toast';
    el.dataset.type = type === 'error' ? 'error' : 'ok';
    el.innerHTML = ICONS[el.dataset.type];

    const text = document.createElement('span');
    text.textContent = message;
    el.append(text);
    host.append(el);

    // errors stay a little longer
    const lifetime = type === 'error' ? LIFETIME_MS + 2000 : LIFETIME_MS;

    setTimeout(() => {
        el.classList.add('is-leaving');
        setTimeout(() => el.remove(), 180);
    }, lifetime);
}

/** Server flash messages are rendered as hidden [data-flash] nodes. */
export function initToasts() {
    document.querySelectorAll('[data-flash]').forEach((node) => {
        toast(node.dataset.flash, node.dataset.type || 'ok');
        node.remove();
    });
}
