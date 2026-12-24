/**
 * fetch() for the JSON endpoints of the admin panel: session cookie, CSRF token
 * and errors as HttpError. An expired session raises "admin:session-expired"
 * (modules/session-timeout.js shows the dialog).
 */

export function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? "";
}

export class HttpError extends Error {
    constructor(status, data) {
        const first = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
        super(first ?? data?.message ?? `Ошибка запроса (${status})`);
        this.status = status;
        this.data = data;
    }
}

/**
 * @param {string} url
 * @param {{ method?: string, body?: FormData|object, headers?: object, signal?: AbortSignal }} [options]
 * @returns {Promise<any>} Decoded JSON, or null when the response has no JSON body
 */
export async function request(
    url,
    { method = "GET", body, headers = {}, signal } = {},
) {
    const isForm = body instanceof FormData;
    const response = await fetch(url, {
        method,
        signal,
        credentials: "same-origin",
        cache: "no-store",
        headers: {
            Accept: "application/json",
            "X-Requested-With": "XMLHttpRequest",
            "X-CSRF-TOKEN": csrfToken(),
            ...(body && !isForm ? { "Content-Type": "application/json" } : {}),
            ...headers,
        },
        body: body && !isForm ? JSON.stringify(body) : body,
    });

    if (response.status === 401 || response.status === 419) {
        document.dispatchEvent(new CustomEvent("admin:session-expired"));
    }

    const data = await response.json().catch(() => null);

    if (!response.ok) throw new HttpError(response.status, data);

    return data;
}
