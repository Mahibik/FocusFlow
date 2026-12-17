/**
 * Progress bars render their real value in markup (style="--to: .62"), so the
 * number is always correct. With JS they start empty and slide to that value
 * once on load (PRD 7.9.6). Changing --to later animates the change.
 */
export function initProgress(root = document) {
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            root.querySelectorAll('.ff-bar:not(.is-in)').forEach((bar) => bar.classList.add('is-in'));
        });
    });
}

export function setBar(bar, ratio) {
    const fill = bar?.querySelector('i');
    if (!fill) return;

    const value = Math.min(1, Math.max(0, Number.isFinite(ratio) ? ratio : 0));
    fill.style.setProperty('--to', String(value));
    bar.classList.add('is-in');
}
