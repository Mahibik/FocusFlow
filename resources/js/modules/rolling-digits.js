/**
 * Rolling timer digits (PRD 7.8.1).
 *
 * Every digit lives in its own fixed-width cell. When a digit changes, the old
 * value slides up and out while the new one rises from below; digits that did
 * not change are never touched, and the container is never animated.
 *
 * This is presentation only: callers pass the text to show, computed from
 * timestamps. Nothing here keeps time.
 */
export class RollingDigits {
    constructor(element) {
        this.el = element;
        this.shape = '';
        this.cells = [];
        this.reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    }

    set(text, { animate = true } = {}) {
        const shape = text.replace(/\d/g, '0');

        if (shape !== this.shape) {
            this.build(text);
            return;
        }

        text.split('').forEach((char, index) => {
            const cell = this.cells[index];
            if (cell && cell.value !== char) this.roll(cell, char, animate);
        });
    }

    build(text) {
        this.shape = text.replace(/\d/g, '0');
        this.cells = [];
        this.el.textContent = '';
        this.el.dataset.wide = String(text.length > 5);

        text.split('').forEach((char) => {
            if (char === ':') {
                const colon = document.createElement('span');
                colon.className = 'ff-colon';
                colon.textContent = ':';
                this.el.append(colon);
                this.cells.push(null);
                return;
            }

            const cell = document.createElement('span');
            cell.className = 'ff-digit';
            const current = document.createElement('span');
            current.textContent = char;
            cell.append(current);
            this.el.append(cell);
            this.cells.push({ el: cell, current, value: char });
        });
    }

    roll(cell, char, animate) {
        // finish any roll that is still in flight so spans never pile up
        cell.el.querySelectorAll('.is-leave').forEach((node) => node.remove());

        const previous = cell.current;
        cell.value = char;

        if (!animate || this.reduced.matches) {
            previous.textContent = char;
            return;
        }

        const next = document.createElement('span');
        next.className = 'is-enter';
        next.textContent = char;
        cell.el.append(next);

        void next.offsetWidth; // commit the start position before transitioning

        next.classList.remove('is-enter');
        previous.classList.add('is-leave');
        cell.current = next;

        setTimeout(() => previous.remove(), 380);
    }
}
