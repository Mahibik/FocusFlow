/**
 * Tiny fetch wrapper for the JSON endpoints (timer, task status/delete, notes).
 * Sends the CSRF token Laravel put in <meta name="csrf-token">.
 */
export class ApiError extends Error {
    constructor(message, status = 0, data = null) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.data = data;
    }
}

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export async function api(url, { method = 'POST', body, signal } = {}) {
    let response;

    try {
        response = await fetch(url, {
            method,
            signal,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
    } catch (error) {
        if (error?.name === 'AbortError') throw error;
        throw new ApiError('Could not reach the server. Check your connection and try again.');
    }

    let data = null;
    try {
        data = await response.json();
    } catch {
        // empty or non-JSON body
    }

    if (!response.ok) {
        let message = data?.message;

        if (response.status === 419) message = 'Your session expired. Reload the page and try again.';
        else if (response.status === 401) message = 'You are signed out. Reload the page to sign in again.';
        else if (data?.errors) message = Object.values(data.errors).flat()[0] ?? message;

        throw new ApiError(message || `Something went wrong (${response.status}).`, response.status, data);
    }

    return data;
}
