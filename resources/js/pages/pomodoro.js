import { api, ApiError } from '../modules/api.js';
import { confirmAction } from '../modules/confirm.js';
import { fmtClock, fmtDuration, fmtTime } from '../modules/format.js';
import { setBar } from '../modules/progress.js';
import { RollingDigits } from '../modules/rolling-digits.js';
import { toast } from '../modules/toast.js';

/**
 * Pomodoro page controller.
 *
 * Integrity rules (PRD 7.8 "Critical Timer Integrity Rules"):
 *  - The countdown is computed from server timestamps (last_resumed_at +
 *    already-accumulated seconds), never by counting ticks. setInterval only
 *    repaints; if it is late or throttled the displayed time is still right.
 *  - Durations and statuses stored in the database are decided by the server.
 *    The client merely asks for "complete" once the time is up, and the server
 *    refuses if it disagrees.
 *  - Refresh, a sleeping device or a background tab all recover by recomputing
 *    from the state the server returns.
 *  - All animation (digits, ring, overlay) is presentation layered on top.
 */
const LABELS = { focus: 'Focus', short_break: 'Short break', long_break: 'Long break' };

const SUBTEXT = {
    focus: {
        idle: 'One task, fully.',
        running: 'Stay with it.',
        paused: 'Paused. Paused time never counts as focus.',
    },
    short_break: {
        idle: 'Stand up, look away from the screen.',
        running: 'Rest. The next round can wait.',
        paused: 'Break paused.',
    },
    long_break: {
        idle: 'You earned a longer pause.',
        running: 'Rest properly. Move a little.',
        paused: 'Break paused.',
    },
};

const SPARK_PATH = 'M12 2l2.4 7.6L22 12l-7.6 2.4L12 22l-2.4-7.6L2 12l7.6-2.4z';
const CHECK_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';

export function initPomodoro() {
    const root = document.querySelector('[data-pomodoro]');
    const stateNode = document.getElementById('pomodoro-state');
    if (!root || !stateNode) return;

    const $ = (selector) => root.querySelector(selector);

    const urls = {
        start: root.dataset.urlStart,
        pause: root.dataset.urlPause,
        resume: root.dataset.urlResume,
        complete: root.dataset.urlComplete,
        reset: root.dataset.urlReset,
        skip: root.dataset.urlSkip,
        state: root.dataset.urlState,
        notes: root.dataset.notesUrl,
    };
    const tz = root.dataset.tz;
    const limits = JSON.parse(root.dataset.limits || '{}');
    const baseTitle = document.title;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

    const timerEl = $('[data-timer]');
    const labelEl = $('[data-label]');
    const digitsEl = $('[data-digits]');
    const subEl = $('[data-sub]');
    const ringEl = $('[data-ring]');
    const primaryEl = $('[data-primary]');
    const resetEl = $('[data-reset]');
    const skipEl = $('[data-skip]');
    const modeButtons = [...root.querySelectorAll('[data-mode-btn]')];
    const durationEl = $('[data-duration]');
    const durationInput = $('[data-dur-input]');
    const durationMinus = $('[data-dur-minus]');
    const durationPlus = $('[data-dur-plus]');
    const taskSelect = $('[data-task-select]');
    const notesEl = $('[data-notes]');
    const notesStatus = $('[data-notes-status]');
    const srEl = $('[data-sr-status]');
    const focusToggle = $('[data-focus-toggle]');
    const historyList = $('[data-history]');
    const historyEmpty = $('[data-history-empty]');

    const digits = new RollingDigits(digitsEl);

    let state = JSON.parse(stateNode.textContent);
    let offset = state.server_now_ms - Date.now(); // server clock minus local clock
    let selectedType = state.next.type; // mode shown while idle
    let customMinutes = null; // null = use the saved default for the mode
    let pendingIdleType = null;
    let busy = false;
    let completing = false;
    let completeRetries = 0;
    let lastType = null;
    let lastStatus = null;
    let overlay = null;
    let autoStartTimer = null;
    let notesTimer = null;
    let audio = null;

    // ------------------------------------------------------------------
    // Time (always derived from timestamps)
    // ------------------------------------------------------------------
    const serverNow = () => Date.now() + offset;

    function elapsedMs() {
        const a = state.active;
        if (!a) return 0;

        let elapsed = a.active_seconds * 1000;
        if (a.status === 'running' && a.last_resumed_at_ms) {
            elapsed += Math.max(0, serverNow() - a.last_resumed_at_ms);
        }
        return elapsed;
    }

    const remainingMs = () => Math.max(0, state.active.duration_seconds * 1000 - elapsedMs());

    const currentType = () => (state.active ? state.active.type : selectedType);

    function defaultSeconds(type) {
        return state.settings.durations[type];
    }

    function idleSeconds() {
        return (customMinutes ?? defaultSeconds(selectedType) / 60) * 60;
    }

    // ------------------------------------------------------------------
    // Rendering
    // ------------------------------------------------------------------
    function swap(element) {
        if (!element || reduced.matches) return;
        element.classList.remove('is-swap');
        void element.offsetWidth;
        element.classList.add('is-swap');
    }

    function announce(text) {
        if (srEl) srEl.textContent = text;
    }

    function render() {
        const active = state.active;
        const type = currentType();
        const status = active ? active.status : 'idle';

        let total;
        let remainingSeconds;
        let ratio;

        if (active) {
            const ms = remainingMs();
            total = active.duration_seconds;
            remainingSeconds = Math.ceil(ms / 1000);
            ratio = total > 0 ? ms / (total * 1000) : 0;
        } else {
            total = idleSeconds();
            remainingSeconds = total;
            ratio = 1;
        }

        const modeChanged = lastType !== null && lastType !== type;

        if (modeChanged) {
            swap(labelEl);
            swap(digitsEl);
            ringEl.classList.add('is-reset');
            setTimeout(() => ringEl.classList.remove('is-reset'), 650);
        }

        if (lastStatus === 'idle' && status === 'running') {
            ringEl.classList.add('is-reset');
            setTimeout(() => ringEl.classList.remove('is-reset'), 650);
        }

        timerEl.dataset.mode = type;
        timerEl.dataset.state = status;
        labelEl.textContent = LABELS[type];
        subEl.textContent = SUBTEXT[type][status];

        digits.set(fmtClock(remainingSeconds), { animate: !modeChanged });

        ringEl.style.strokeDashoffset = String(100 * (1 - Math.min(1, Math.max(0, ratio))));
        ringEl.style.visibility = ratio <= 0.002 ? 'hidden' : 'visible';

        // controls
        const action = status === 'idle' ? 'start' : status === 'running' ? 'pause' : 'resume';
        const startLabel = type === 'focus' ? 'Start focus' : 'Start break';

        if (primaryEl.dataset.action !== action || (action === 'start' && primaryEl.dataset.startLabel !== startLabel)) {
            const template = root.querySelector(`template[data-tpl="${action}"]`);
            const content = template.content.cloneNode(true);
            const label = content.querySelector('[data-primary-label]');
            if (label && action === 'start') label.textContent = startLabel;

            primaryEl.replaceChildren(content);
            primaryEl.dataset.action = action;
            primaryEl.dataset.startLabel = startLabel;
            primaryEl.setAttribute('aria-label', action === 'start' ? startLabel : action === 'pause' ? 'Pause timer' : 'Resume timer');
            if (lastStatus !== null) swap(primaryEl.firstElementChild);
        }

        primaryEl.disabled = busy;
        resetEl.disabled = busy || !active;
        skipEl.disabled = busy || !active;

        modeButtons.forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.modeBtn === type));
            button.disabled = Boolean(active) || busy;
        });

        const locked = Boolean(active) || busy;
        durationInput.disabled = locked;
        durationMinus.disabled = locked;
        durationPlus.disabled = locked;
        if (document.activeElement !== durationInput) durationInput.value = String(Math.round(total / 60));

        if (taskSelect) {
            taskSelect.disabled = locked;
            if (active) taskSelect.value = active.task ? String(active.task.id) : '';
        }

        document.title = active ? `${fmtClock(remainingSeconds)} - ${LABELS[type]} | FocusFlow` : baseTitle;

        lastType = type;
        lastStatus = status;
    }

    function renderToday() {
        const today = state.today;

        root.querySelectorAll('[data-today-focus]').forEach((el) => (el.textContent = fmtDuration(today.focus_seconds)));
        root.querySelectorAll('[data-today-sessions]').forEach((el) => (el.textContent = String(today.focus_sessions)));
        root.querySelectorAll('[data-goal-text]').forEach((el) => {
            el.textContent = `${fmtDuration(today.focus_seconds)} of ${fmtDuration(today.goal_seconds)}`;
        });
        root.querySelectorAll('[data-goal-percent]').forEach((el) => (el.textContent = `${today.goal_percent}%`));
        root.querySelectorAll('[data-goal-bar]').forEach((bar) => setBar(bar, today.goal_percent / 100));

        const cycle = $('[data-cycle]');
        if (cycle) {
            cycle.replaceChildren(
                ...Array.from({ length: today.cycle_total }, (_, i) => {
                    const dot = document.createElement('i');
                    if (i < today.cycle_done) dot.className = 'is-done';
                    return dot;
                }),
            );
            cycle.setAttribute('aria-label', `${today.cycle_done} of ${today.cycle_total} focus sessions before a long break`);
        }
    }

    function renderHistory() {
        if (!historyList) return;

        historyList.replaceChildren(
            ...state.history.map((item) => {
                const li = document.createElement('li');
                li.className = 'ff-row';

                const left = document.createElement('div');
                left.className = 'min-w-0 flex-1';

                const title = document.createElement('p');
                title.className = 'truncate font-semibold';
                title.textContent = LABELS[item.type] ?? item.type;

                const sub = document.createElement('p');
                sub.className = 'truncate text-[13px] ff-muted';
                sub.textContent = item.task_title || (item.type === 'focus' ? 'No task linked' : 'Break');

                left.append(title, sub);

                const right = document.createElement('div');
                right.className = 'flex flex-none flex-col items-end gap-1';

                const when = document.createElement('span');
                when.className = 'text-[13px] ff-muted tabular-nums';
                when.textContent = item.ended_at_ms ? fmtTime(item.ended_at_ms, tz) : '';

                const chip = document.createElement('span');
                const done = item.status === 'completed';
                chip.className = `ff-chip ${done ? 'ff-chip--ok' : 'ff-chip--plain'}`;
                chip.textContent = done ? fmtDuration(item.focused_seconds) : `Stopped at ${fmtDuration(item.focused_seconds)}`;

                right.append(when, chip);
                li.append(left, right);
                return li;
            }),
        );

        if (historyEmpty) historyEmpty.hidden = state.history.length > 0;
    }

    // ------------------------------------------------------------------
    // State from the server
    // ------------------------------------------------------------------
    function applyState(next, { away = false } = {}) {
        const hadActive = Boolean(state?.active);

        state = next;
        offset = next.server_now_ms - Date.now();

        if (hadActive && !next.active) {
            selectedType = pendingIdleType ?? next.next.type;
            customMinutes = null;
            pendingIdleType = null;
            if (notesEl) notesEl.value = '';
            if (notesStatus) notesStatus.textContent = '';
        }

        if (next.active && notesEl && document.activeElement !== notesEl && next.active.notes != null) {
            notesEl.value = next.active.notes;
        }

        renderToday();
        renderHistory();
        render();

        if (next.finished) showComplete(next.finished, { away });
    }

    async function sync() {
        if (busy) return;

        try {
            const response = await api(urls.state, { method: 'GET' });
            // A session the server finished while this tab was away: show it
            // quietly (no chime, no auto-start) like a page load does.
            applyState(response.state, { away: true });
        } catch {
            // offline: keep counting from the last known timestamps
        }
    }

    function handleError(error) {
        if (error instanceof ApiError) {
            toast(error.message, 'error');
            if (error.data?.state) applyState(error.data.state);
            return;
        }
        toast('Something went wrong. Please try again.', 'error');
    }

    async function guarded(task) {
        if (busy) return;

        busy = true;
        render();

        try {
            await task();
        } catch (error) {
            handleError(error);
        } finally {
            busy = false;
            render();
        }
    }

    // ------------------------------------------------------------------
    // Commands
    // ------------------------------------------------------------------
    async function flushNotes() {
        if (notesTimer) {
            clearTimeout(notesTimer);
            notesTimer = null;
            await saveNotes();
        }
    }

    async function saveNotes() {
        const active = state.active;
        if (!active || !notesEl) return;

        try {
            await api(urls.notes.replace('__ID__', active.id), { body: { notes: notesEl.value } });
            notesStatus.textContent = 'Saved';
        } catch {
            notesStatus.textContent = 'Not saved';
        }
    }

    function start() {
        return guarded(async () => {
            unlockAudio();
            dismissComplete();

            const body = {
                type: selectedType,
                task_id: taskSelect && taskSelect.value ? Number(taskSelect.value) : null,
            };

            if (customMinutes !== null && customMinutes * 60 !== defaultSeconds(selectedType)) {
                body.duration_minutes = customMinutes;
            }

            const response = await api(urls.start, { body });
            applyState(response.state);
            announce(`${LABELS[body.type]} started`);

            if (notesEl && notesEl.value.trim() !== '') saveNotes();
        });
    }

    function command(url, message) {
        return guarded(async () => {
            const response = await api(url, { body: {} });
            applyState(response.state);
            announce(message);
        });
    }

    async function complete() {
        if (completing) return;
        completing = true;

        try {
            await flushNotes();
            const response = await api(urls.complete, { body: {} });
            completeRetries = 0;
            applyState(response.state);
        } catch (error) {
            if (error instanceof ApiError && error.status === 422 && completeRetries < 6) {
                // The server's clock says there is still a moment left. Re-sync and ask again.
                completeRetries += 1;
                if (error.data?.state) applyState(error.data.state);
                setTimeout(() => {
                    completing = false;
                    tick();
                }, 1000);
                return;
            }

            completeRetries = 0;
            handleError(error);
            if (!(error instanceof ApiError) || error.status === 0) {
                setTimeout(() => {
                    completing = false;
                    sync();
                }, 3000);
                return;
            }
        }

        completing = false;
    }

    async function onReset() {
        const active = state.active;
        if (!active || busy) return;

        if (active.type === 'focus' && elapsedMs() >= 60000) {
            const ok = await confirmAction({
                title: 'Reset this session?',
                message: 'The time so far will not count as focus time.',
                confirmLabel: 'Reset',
            });
            if (!ok) return;
        }

        await guarded(async () => {
            await flushNotes();
            pendingIdleType = active.type;
            const response = await api(urls.reset, { body: {} });
            applyState(response.state);
            announce('Timer reset');
        });
    }

    async function onSkip() {
        const active = state.active;
        if (!active || busy) return;

        await guarded(async () => {
            await flushNotes();
            const response = await api(urls.skip, { body: {} });
            pendingIdleType = response.skip_to ?? null;
            applyState(response.state);
            announce(`Skipped to ${LABELS[selectedType]}`);
        });
    }

    function onPrimary() {
        if (busy) return;

        const action = primaryEl.dataset.action;
        if (action === 'start') return start();
        if (action === 'pause') return command(urls.pause, 'Paused');
        return command(urls.resume, 'Resumed');
    }

    // ------------------------------------------------------------------
    // Completion feedback
    // ------------------------------------------------------------------
    function unlockAudio() {
        try {
            audio ??= new (window.AudioContext || window.webkitAudioContext)();
            if (audio.state === 'suspended') audio.resume();
        } catch {
            audio = null;
        }
    }

    function chime(kind) {
        if (!state.settings.sound_enabled) return;

        try {
            unlockAudio();
            if (!audio) return;

            const notes = kind === 'focus' ? [[880, 0], [1318.5, 0.18]] : [[659.25, 0]];
            const start = audio.currentTime;

            notes.forEach(([frequency, delay]) => {
                const osc = audio.createOscillator();
                const gain = audio.createGain();
                osc.type = 'sine';
                osc.frequency.value = frequency;
                gain.gain.setValueAtTime(0.0001, start + delay);
                gain.gain.exponentialRampToValueAtTime(kind === 'focus' ? 0.2 : 0.1, start + delay + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, start + delay + 0.7);
                osc.connect(gain).connect(audio.destination);
                osc.start(start + delay);
                osc.stop(start + delay + 0.75);
            });
        } catch {
            // sound is optional
        }
    }

    function dismissComplete() {
        clearTimeout(autoStartTimer);
        if (!overlay) return;

        const node = overlay;
        overlay = null;

        if (reduced.matches) {
            node.remove();
        } else {
            node.classList.add('is-leaving');
            setTimeout(() => node.remove(), 170);
        }
    }

    function showComplete(finished, { away = false } = {}) {
        if (overlay || finished.status !== 'completed') return;

        const isFocus = finished.type === 'focus';
        const nextType = state.next.type;
        const auto = !away && ((isFocus && state.settings.auto_start_break) || (!isFocus && state.settings.auto_start_focus));

        overlay = document.createElement('div');
        overlay.className = 'ff-complete';
        overlay.dataset.kind = isFocus ? 'focus' : 'break';
        overlay.setAttribute('role', 'status');

        const inner = document.createElement('div');
        inner.className = 'relative';

        const badge = document.createElement('div');
        badge.className = 'ff-complete__badge';
        badge.innerHTML = CHECK_SVG;

        if (isFocus && !reduced.matches) {
            for (let i = 0; i < 6; i += 1) {
                const angle = (Math.PI * 2 * i) / 6 + 0.3;
                const spark = document.createElement('span');
                spark.className = 'ff-spark';
                spark.style.setProperty('--x', `${Math.cos(angle) * 92}px`);
                spark.style.setProperty('--y', `${Math.sin(angle) * 92}px`);
                spark.style.setProperty('--d', `${120 + i * 40}ms`);
                spark.innerHTML = `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="${SPARK_PATH}"/></svg>`;
                badge.append(spark);
            }
        }

        const heading = document.createElement('h3');
        heading.className = 'text-2xl font-bold text-white';
        heading.textContent = isFocus ? 'Focus session complete' : 'Break is over';

        const detail = document.createElement('p');
        detail.className = 'mx-auto mt-2 max-w-[28ch] text-[15px] ff-muted';
        detail.textContent = isFocus
            ? `${fmtDuration(finished.focused_seconds)} logged${finished.task_title ? ` on ${finished.task_title}` : ''}.${away ? ' It finished while you were away.' : ''}`
            : away ? 'It ended while you were away.' : 'Ready when you are.';

        inner.append(badge, heading, detail);

        if (!auto) {
            const actions = document.createElement('div');
            actions.className = 'mt-6 flex flex-wrap justify-center gap-3';

            const go = document.createElement('button');
            go.type = 'button';
            go.className = 'ff-btn ff-btn--lime';
            go.textContent = `Start ${nextType === 'focus' ? 'focus' : nextType === 'long_break' ? 'long break' : 'break'}`;
            go.addEventListener('click', () => start());

            const later = document.createElement('button');
            later.type = 'button';
            later.className = 'ff-btn ff-btn--ghost-dark';
            later.textContent = 'Not now';
            later.addEventListener('click', () => {
                dismissComplete();
                primaryEl.focus({ preventScroll: true });
            });

            actions.append(go, later);
            inner.append(actions);
            overlay.append(inner);
            timerEl.append(overlay);
            go.focus({ preventScroll: true });
        } else {
            overlay.append(inner);
            timerEl.append(overlay);
            autoStartTimer = setTimeout(() => {
                dismissComplete();
                start();
            }, 1800);
        }

        if (!away) chime(isFocus ? 'focus' : 'break');
        announce(isFocus ? 'Focus session complete' : 'Break is over');
    }

    // ------------------------------------------------------------------
    // Events
    // ------------------------------------------------------------------
    function tick() {
        const active = state.active;
        if (!active || active.status !== 'running') return;

        render();

        if (remainingMs() <= 0 && !completing) complete();
    }

    primaryEl.addEventListener('click', onPrimary);
    resetEl.addEventListener('click', onReset);
    skipEl.addEventListener('click', onSkip);

    modeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            if (state.active || busy) return;
            selectedType = button.dataset.modeBtn;
            customMinutes = null;
            render();
        });
    });

    function setMinutes(value) {
        const key = selectedType;
        const [min, max] = limits[key] ?? [1, 180];
        const parsed = Math.round(Number(value));
        const clamped = Math.min(max, Math.max(min, Number.isFinite(parsed) ? parsed : defaultSeconds(key) / 60));

        customMinutes = clamped === defaultSeconds(key) / 60 ? null : clamped;
        render();
    }

    durationMinus.addEventListener('click', () => setMinutes(idleSeconds() / 60 - 1));
    durationPlus.addEventListener('click', () => setMinutes(idleSeconds() / 60 + 1));
    durationInput.addEventListener('change', () => setMinutes(durationInput.value));
    durationInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            setMinutes(durationInput.value);
            durationInput.blur();
        }
    });

    if (notesEl) {
        notesEl.addEventListener('input', () => {
            if (notesStatus) notesStatus.textContent = '';
            if (!state.active) return;

            clearTimeout(notesTimer);
            notesTimer = setTimeout(() => {
                notesTimer = null;
                saveNotes();
            }, 800);
        });
    }

    if (focusToggle) {
        const setFocusMode = (on) => {
            document.documentElement.classList.toggle('ff-focus-mode', on);
            focusToggle.setAttribute('aria-pressed', String(on));
            focusToggle.querySelector('[data-focus-label]').textContent = on ? 'Exit focus mode' : 'Focus mode';
        };

        focusToggle.addEventListener('click', () => setFocusMode(!document.documentElement.classList.contains('ff-focus-mode')));

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && document.documentElement.classList.contains('ff-focus-mode') && !document.querySelector('dialog[open]')) {
                setFocusMode(false);
            }
        });

        // focus mode is a view option, not state: never carry it across pages
        window.addEventListener('pagehide', () => document.documentElement.classList.remove('ff-focus-mode'));
    }

    // Timer recovery: a returning tab, a restored page or a reconnect all re-sync
    // from the server, which also completes sessions that ended while away.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            render();
            sync();
        }
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) sync();
    });
    window.addEventListener('online', sync);

    // Spotify Embed: switch the player to another saved playlist.
    const frame = $('[data-playlist-frame]');
    root.querySelectorAll('[data-playlist-load]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!frame) return;
            frame.src = button.dataset.playlistLoad;
            frame.title = `Spotify playlist: ${button.dataset.playlistTitle}`;
        });
    });

    // ------------------------------------------------------------------
    // Boot
    // ------------------------------------------------------------------
    const preselect = root.dataset.preselectTask;
    if (taskSelect && preselect && !state.active) taskSelect.value = preselect;

    renderToday();
    renderHistory();
    render();

    if (state.active?.notes && notesEl) notesEl.value = state.active.notes;
    if (state.finished) showComplete(state.finished, { away: true });

    setInterval(tick, 250);
    tick();
}
