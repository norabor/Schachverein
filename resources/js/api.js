// The interface talks to the server only through API v1 (REQ-017).

export class ApiError extends Error {
    constructor(status, body) {
        super(body?.message || `Fehler ${status}`);
        this.status = status;
        this.errors = body?.errors || {};
    }
}

function xsrfToken() {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : null;
}

export async function api(method, path, body, { raw = false } = {}) {
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    const token = xsrfToken();
    if (token) headers['X-XSRF-TOKEN'] = token;
    let payload;
    if (body instanceof FormData) {
        payload = body;
    } else if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }
    const response = await fetch('/api/v1' + path, { method, headers, body: payload, credentials: 'same-origin' });
    if (response.status === 401 && !path.startsWith('/auth/login') && !path.startsWith('/auth/two-factor')) {
        window.location.href = '/login?next=' + encodeURIComponent(location.pathname + location.search);
        throw new ApiError(401, { message: 'Bitte anmelden.' });
    }
    if (!response.ok) {
        throw new ApiError(response.status, await response.json().catch(() => null));
    }
    if (raw) return response;
    if (response.status === 204) return null;
    return response.json();
}

export const get = (path) => api('GET', path);
export const post = (path, body = {}) => api('POST', path, body);
export const patch = (path, body) => api('PATCH', path, body);
export const put = (path, body) => api('PUT', path, body);
export const del = (path) => api('DELETE', path);

/** Downloads a file from the API, keeping the file name the server suggests. */
export async function download(path) {
    const response = await api('GET', path, undefined, { raw: true });
    const disposition = response.headers.get('Content-Disposition') || '';
    const match = disposition.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i);
    const name = match ? decodeURIComponent(match[1]) : 'download';
    const blob = await response.blob();
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = name;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}
