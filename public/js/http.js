const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export class ApiError extends Error {
    constructor(message, code, status, details = {}) {
        super(message);
        this.code = code;
        this.status = status;
        this.details = details;
    }
}

export async function request(url, { method = 'GET', body } = {}) {
    const options = {
        method,
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
    };

    if (body !== undefined) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    let response;

    try {
        response = await fetch(url, options);
    } catch {
        throw new ApiError('Could not reach the server. Check your connection.', 'network', 0);
    }

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
        const firstValidationError = payload.errors ? Object.values(payload.errors)[0]?.[0] : null;
        const error = new ApiError(
            firstValidationError || payload.message || 'Something went wrong. Please try again.',
            payload.error || (response.status === 422 ? 'validation' : 'http_' + response.status),
            response.status,
            payload,
        );

        if (error.code === 'gmail_reconnect_required') {
            document.dispatchEvent(new CustomEvent('mailmind:reconnect-required'));
        }

        if (response.status === 419) {
            error.message = 'Your session expired. Reload the page and try again.';
        }

        throw error;
    }

    return payload;
}
