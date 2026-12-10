export async function apiFetch<T>(
    input: RequestInfo,
    init: RequestInit = {},
): Promise<T> {
    const csrf = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    const headers = new Headers(init.headers ?? {});

    if (csrf) {
        headers.set('X-CSRF-TOKEN', csrf);
    }

    if (
        !headers.has('Content-Type') &&
        init.body &&
        !(init.body instanceof FormData)
    ) {
        headers.set('Content-Type', 'application/json');
    }

    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');

    const response = await fetch(input, {
        credentials: 'same-origin',
        ...init,
        headers,
    });

    if (!response.ok) {
        const text = await response.text();
        let message = text;

        let payload: {
            message?: string;
            errors?: Record<string, string[]>;
            suggested_time?: string;
        } | null = null;

        try {
            payload = JSON.parse(text) as {
                message?: string;
                errors?: Record<string, string[]>;
                suggested_time?: string;
            };
            message =
                payload.message ??
                Object.values(payload.errors ?? {})
                    .flat()
                    .at(0) ??
                text;
        } catch {
            // Keep plain-text responses unchanged.
        }

        throw Object.assign(
            new Error(
                message || `Request failed with status ${response.status}`,
            ),
            { status: response.status, payload },
        );
    }

    return response.json() as Promise<T>;
}
