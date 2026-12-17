# FocusFlow

A personal productivity web app: tasks, a Pomodoro timer you can trust, a calendar with a focus heatmap, goals and analytics. Built to the FocusFlow PRD v1.3 on Laravel 13.

**Stack:** Laravel 13 (PHP 8.3+), Blade, Tailwind CSS v4, vanilla JavaScript (ES modules), Chart.js 4, Vite 7, MySQL 8.

## Features

| Area | What it does |
| --- | --- |
| Authentication | Register, log in, log out, profile and password change. Every record belongs to one user. |
| Dashboard | Today's focus, tasks done and Pomodoros, a weekly focus tracker, today's tasks and the upcoming schedule. |
| Tasks | Create, edit, delete. Categories, priority, status, deadline, search and filters. Status changes are instant and roll back if the server refuses. |
| Pomodoro | Focus, short break, long break. Start, pause, resume, reset, skip, custom length, session notes, focus mode. Refresh-proof and sleep-proof (see below). |
| Music | Paste a Spotify playlist link. Only `open.spotify.com` playlist links are accepted and the player uses Spotify's own embed. |
| Calendar | Month heatmap, week and day views, schedules, task deadlines, a day detail panel. |
| Goals | Targets for focus minutes or finished tasks. Progress is calculated from your data, never typed in. |
| Analytics | Daily, weekly, monthly focus, trend, comparison with the previous period, focus by category. |
| Settings | Timer lengths, long-break interval, daily goal, auto-start, sound. |

## Setup

Requirements: PHP 8.3+ with the usual Laravel extensions, Composer, Node 20.19+ (or 22.12+, required by Vite 7), MySQL 8.

```bash
composer install
cp .env.example .env          # then set DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan key:generate
php artisan migrate
npm install
npm run build                 # or `npm run dev` while developing
php artisan serve
```

`composer run setup` does the same in one go (it expects a reachable database). `composer run dev` starts the PHP server and Vite together.

`.env.example` contains no secrets. Never commit your own `.env`.

## Tests

```bash
php artisan test
```

The suite runs on in-memory SQLite, so it needs no database server. It covers:

- **Timer integrity**: the server refuses early completion, allows one second of tolerance, never counts paused time, completes sessions that ended while the device slept at their due time, and keeps one active session per user.
- **Data isolation**: other people's tasks, goals, schedules, playlists and session notes answer 404, and the timer state never leaks across accounts.
- **Statistics**: only completed focus sessions count, a session belongs to the user's local day, heatmap levels use the PRD thresholds.
- **Authentication** and a smoke test that renders every page.
- **Spotify link validation** and the formatting helpers.

## How the timer stays honest

- The browser only displays the countdown. It is computed from server timestamps (`last_resumed_at` plus the seconds already accumulated), not by counting ticks, so a throttled or sleeping tab still shows the right time.
- Durations, statuses and focus seconds in the database are decided by `App\Services\TimerService`. The client asks to complete once the time is up and the server refuses if it disagrees.
- Pause, resume, reset, skip and complete run in a transaction that locks the user's row, so two tabs cannot race each other or create a second active session.
- Refresh, a returning tab, going back online or reopening the page all recover from the server state. A session that ended while you were away is completed at the moment it was due.
- Only completed focus sessions count towards statistics. Reset, skip and breaks never do. Deleting a task keeps its focus history.

## Time zones

Timestamps are stored in UTC. Each user has a timezone (set at registration from the browser, editable on the Profile page). Daily totals, the calendar and the heatmap use that user's local midnight.

## Project layout

```
app/Http/Controllers     one controller per area (thin: validate, call a service, return a view)
app/Services             TimerService, FocusStatsService, GoalProgressService
app/Support              SpotifyPlaylist (link validation), Format
app/Models               Eloquent models
resources/views          Blade views and components
resources/css/app.css    design system (Tailwind v4 @theme tokens + ff-* components)
resources/js             app.js entry, modules/ (shared), pages/ (pomodoro, analytics: code-split)
public/brand             logo SVGs, favicon, apple-touch-icon
tests                    PHPUnit unit and feature tests
```

## Design notes

- Palette: lime `#C6FF35`, asphalt `#171717`, paper `#F5F5F2`, forest `#397A36`. Display type Bricolage Grotesque, body type Inter (self-hosted through Fontsource, no external requests).
- Motion: page transitions use the View Transitions API with a CSS fallback; timer digits roll only where they change; progress bars fill once. Everything respects `prefers-reduced-motion`.
- Accessibility: keyboard focus is always visible, dialogs are native `<dialog>`, the timer announces state changes to screen readers, and tooltips are hidden on touch devices.

## Security

- CSRF protection on every form and on the JSON endpoints.
- Ownership is checked on every record and the response is 404 so existence is not revealed. Foreign keys are validated with `Rule::exists(...)->where('user_id', ...)`.
- Colours are validated before reaching inline styles; Spotify URLs are reduced to a playlist ID and rebuilt, so the iframe can never point at another host.
- Login and registration are rate-limited.
