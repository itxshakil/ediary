/** Laravel puts its CSRF token in this cookie and expects it back as a header. */
const csrfToken = () => decodeURIComponent(document.cookie?.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '');

async function send(method, url, body, { signal } = {}) {
    const isJson = body !== undefined && !(body instanceof FormData);
    const response = await fetch(url, {
        method,
        signal,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': csrfToken(),
            ...(isJson && { 'Content-Type': 'application/json' }),
        },
        body: isJson ? JSON.stringify(body) : body,
    });

    // An empty answer or an error page isn't JSON.
    const data = await response.json().catch(() => null);
    if (!response.ok) {
        throw Object.assign(new Error(`${method} ${url} failed with ${response.status}`), { response: { status: response.status, data } });
    }

    return { data };
}

/** Requests to our own server. Anything but success is thrown, with { status, data } in error.response. */
export const http = {
    get: (url, options) => send('GET', url, undefined, options),
    post: (url, body, options) => send('POST', url, body, options),
    delete: (url, body, options) => send('DELETE', url, body, options),
};
