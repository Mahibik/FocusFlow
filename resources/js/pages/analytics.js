import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement, BarController, BarElement, CategoryScale, DoughnutController,
    Filler, Legend, LineController, LineElement, LinearScale, PointElement, Tooltip,
);

/**
 * Analytics charts (PRD 4.9). Lime is the primary data colour, so the charts
 * sit on dark cards where it keeps full contrast. Each chart is created once
 * per page load; data is prepared server-side and passed as JSON.
 */
const LIME = '#C6FF35';
const PAPER = '#F5F5F2';
const MUTED = '#a9a9a2';
const GRID = 'rgba(255, 255, 255, 0.09)';

const minutes = (value) => {
    const h = Math.floor(value / 60);
    const m = Math.round(value % 60);
    return h > 0 ? (m > 0 ? `${h}h ${m}m` : `${h}h`) : `${m}m`;
};

export function initAnalytics() {
    const node = document.getElementById('analytics-data');
    if (!node) return;

    const data = JSON.parse(node.textContent);
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    Chart.defaults.font.family = '"Inter Variable", ui-sans-serif, system-ui, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = MUTED;
    Chart.defaults.animation = reduced ? false : { duration: 650, easing: 'easeOutQuart' };

    const tooltip = {
        backgroundColor: PAPER,
        titleColor: '#171717',
        bodyColor: '#171717',
        padding: 10,
        cornerRadius: 10,
        displayColors: false,
        callbacks: { label: (ctx) => minutes(ctx.parsed.y ?? ctx.parsed) },
    };

    const scales = {
        x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 12 } },
        y: {
            beginAtZero: true,
            grid: { color: GRID },
            border: { display: false },
            ticks: { precision: 0, callback: (value) => (value >= 60 ? `${Math.round(value / 60)}h` : `${value}m`) },
        },
    };

    const bar = document.getElementById('chart-bar');
    if (bar) {
        new Chart(bar, {
            type: 'bar',
            data: {
                labels: data.bar.labels,
                datasets: [{ data: data.bar.values, backgroundColor: LIME, hoverBackgroundColor: PAPER, borderRadius: 8, borderSkipped: false, maxBarThickness: 34 }],
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip }, scales },
        });
    }

    const line = document.getElementById('chart-line');
    if (line) {
        new Chart(line, {
            type: 'line',
            data: {
                labels: data.trend.labels,
                datasets: [{
                    data: data.trend.values,
                    borderColor: LIME,
                    backgroundColor: 'rgba(198, 255, 53, 0.12)',
                    borderWidth: 3,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#171717',
                    pointBorderColor: LIME,
                    pointBorderWidth: 2,
                    tension: 0.3,
                    fill: true,
                }],
            },
            options: { responsive: true, maintainAspectRatio: false, interaction: { intersect: false, mode: 'index' }, plugins: { legend: { display: false }, tooltip }, scales },
        });
    }

    const doughnut = document.getElementById('chart-doughnut');
    if (doughnut && data.categories.length > 0) {
        new Chart(doughnut, {
            type: 'doughnut',
            data: {
                labels: data.categories.map((c) => c.label),
                datasets: [{
                    data: data.categories.map((c) => Math.round(c.seconds / 60)),
                    backgroundColor: data.categories.map((_, i) => data.palette[i % data.palette.length]),
                    borderColor: '#171717',
                    borderWidth: 3,
                    hoverOffset: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { display: false }, tooltip: { ...tooltip, callbacks: { label: (ctx) => `${ctx.label}: ${minutes(ctx.parsed)}` } } },
            },
        });
    }
}
