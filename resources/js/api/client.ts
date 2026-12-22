const BASE_URL = '/api/v1';

const HTTP_UNAUTHORIZED = 401;
const HTTP_PAGE_EXPIRED = 419;
const HTTP_TOO_MANY_REQUESTS = 429;

export type QueryParams = Record<string, string | number | boolean | undefined>;

interface RequestOptions {
    method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
    body?: unknown;
    query?: QueryParams;
    signal?: AbortSignal;
}

export class ApiError extends Error {
    constructor(
        message: string,
        readonly status: number,
        /** Validation messages keyed by field name. */
        readonly errors: Record<string, string[]> = {},
    ) {
        super(message);
        this.name = 'ApiError';
    }
}

let handleUnauthorized: () => void = () => {};

/** Registers what happens when the session has expired. */
export function onUnauthorized(handler: () => void): void {
    handleUnauthorized = handler;
}

export function buildUrl(path: string, query: QueryParams = {}): string {
    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(query)) {
        if (value !== undefined && value !== '') {
            params.set(key, typeof value === 'boolean' ? String(Number(value)) : String(value));
        }
    }

    const search = params.toString();

    return `${BASE_URL}${path}${search ? `?${search}` : ''}`;
}

/** Laravel sets this cookie on every response and expects it back in a header. */
function csrfToken(): string {
    const cookie = document.cookie.split('; ').find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}

async function send(
    path: string,
    { method = 'GET', body, query, signal }: RequestOptions,
): Promise<Response> {
    const headers: Record<string, string> = { Accept: 'application/json', 'X-XSRF-TOKEN': csrfToken() };

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    try {
        return await fetch(buildUrl(path, query), {
            method,
            headers,
            signal,
            body: body === undefined ? undefined : JSON.stringify(body),
        });
    } catch (error) {
        if (error instanceof DOMException && error.name === 'AbortError') {
            throw error;
        }

        throw new ApiError('Cannot reach the server. Check your connection and try again.', 0);
    }
}

async function toApiError(response: Response): Promise<ApiError> {
    if (response.status === HTTP_TOO_MANY_REQUESTS) {
        return new ApiError('Too many attempts. Wait a minute and try again.', response.status);
    }

    const isServerError = response.status >= 500;
    const payload: { message?: string; errors?: Record<string, string[]> } = await response
        .json()
        .catch(() => ({}));

    return new ApiError(
        (!isServerError && payload.message) || 'Something went wrong on our side. Please try again.',
        response.status,
        payload.errors,
    );
}

async function request(path: string, options: RequestOptions = {}): Promise<Response> {
    let response = await send(path, options);

    if (response.status === HTTP_PAGE_EXPIRED) {
        // The CSRF token is out of date. Any GET request renews its cookie, so retry once.
        await send('/user', {});
        response = await send(path, options);
    }

    if (response.ok) {
        return response;
    }

    if (response.status === HTTP_UNAUTHORIZED) {
        handleUnauthorized();
    }

    throw await toApiError(response);
}

async function json<T>(path: string, options?: RequestOptions): Promise<T> {
    return (await request(path, options)).json() as Promise<T>;
}

export const http = {
    get: <T>(path: string, query?: QueryParams, signal?: AbortSignal) => json<T>(path, { query, signal }),
    post: <T>(path: string, body: unknown) => json<T>(path, { method: 'POST', body }),
    put: <T>(path: string, body: unknown) => json<T>(path, { method: 'PUT', body }),
    /** For endpoints that answer with 204 No Content. */
    send: async (method: 'POST' | 'PUT' | 'DELETE', path: string, body?: unknown): Promise<void> => {
        await request(path, { method, body });
    },
    blob: async (path: string, query?: QueryParams): Promise<Blob> => (await request(path, { query })).blob(),
};
