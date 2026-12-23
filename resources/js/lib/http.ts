export function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export function sendJson(method: 'POST' | 'PATCH' | 'PUT' | 'DELETE', url: string, body?: unknown): Promise<Response> {
    return fetch(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });
}

export async function errorMessage(res: Response, fallback = 'Request failed.'): Promise<string> {
    if (res.status === 419) return 'Your session expired. Refresh the page and try again.';
    if (res.status === 429) return 'Too many requests. Wait a moment and try again.';

    try {
        const json = await res.json();

        if (json.errors) {
            return String((Object.values(json.errors) as string[][]).flat()[0] ?? fallback);
        }

        return json.message ?? fallback;
    } catch {
        return fallback;
    }
}