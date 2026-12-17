/** 5400 -> "1h 30m", 2700 -> "45m", 30 -> "<1m". Mirrors App\Support\Format::duration(). */
export function fmtDuration(seconds) {
    const total = Math.max(0, Math.round(seconds));
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);

    if (hours > 0) return minutes > 0 ? `${hours}h ${minutes}m` : `${hours}h`;
    if (minutes > 0) return `${minutes}m`;
    return total > 0 ? '<1m' : '0m';
}

/** 1500 -> "25:00" */
export function fmtClock(seconds) {
    const total = Math.max(0, Math.floor(seconds));
    return `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
}

/** Clock time in the user's own timezone (falls back to the browser's). */
export function fmtTime(ms, timeZone) {
    const options = { hour: '2-digit', minute: '2-digit', hour12: false };

    try {
        return new Intl.DateTimeFormat('en-GB', { ...options, timeZone }).format(new Date(ms));
    } catch {
        return new Intl.DateTimeFormat('en-GB', options).format(new Date(ms));
    }
}
