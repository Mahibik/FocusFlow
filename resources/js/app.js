import { initConfirmForms } from './modules/confirm.js';
import { initDialogs } from './modules/dialog.js';
import { initForms } from './modules/forms.js';
import { initProgress } from './modules/progress.js';
import { initTasks } from './modules/tasks.js';
import { initToasts } from './modules/toast.js';

/**
 * Single JS entry point (loaded through Vite). Shared behaviour starts here;
 * the heavier page scripts are code-split and only fetched on their own page,
 * so Chart.js never reaches pages that do not draw charts.
 */
initDialogs();
initConfirmForms();
initForms();
initTasks();
initProgress();
initToasts();

const page = document.body.dataset.page;

if (page === 'pomodoro') {
    import('./pages/pomodoro.js').then((module) => module.initPomodoro());
}

if (page === 'analytics') {
    import('./pages/analytics.js').then((module) => module.initAnalytics());
}
