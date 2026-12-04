function xsrf(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

/**
 * JSON over fetch with Laravel's CSRF cookie, for the few calls that are not page visits.
 */
export async function request<T = unknown>(url: string, options: { method?: string; body?: unknown } = {}): Promise<T> {
    const isForm = options.body instanceof FormData;
    const response = await fetch(url, {
        method: options.method ?? 'GET',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrf(),
            ...(options.body !== undefined && !isForm ? { 'Content-Type': 'application/json' } : {}),
        },
        body: options.body === undefined ? undefined : isForm ? (options.body as FormData) : JSON.stringify(options.body),
    });

    if (!response.ok) {
        const data = await response.json().catch(() => ({}));
        const error = new Error((data as { message?: string }).message ?? response.statusText) as Error & { status: number; data: unknown };
        error.status = response.status;
        error.data = data;
        throw error;
    }

    return (response.status === 204 ? undefined : await response.json()) as T;
}

/**
 * The same call when the answer is a document (an email to show in a frame) rather than JSON.
 */
export async function requestText(url: string, body: unknown): Promise<string> {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'text/html, application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf() },
        body: JSON.stringify(body),
    });

    if (!response.ok) {
        const data = (await response.json().catch(() => ({}))) as { message?: string };
        throw new Error(data.message ?? response.statusText);
    }

    return response.text();
}
