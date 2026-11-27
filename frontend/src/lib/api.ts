import { Platform } from 'react-native';

// Over https the page and the API share one address (nginx sends /api/ to the backend).
const isSecureWeb = Platform.OS === 'web' && location.protocol === 'https:';

// In the browser the page is opened from the server PC, so the API is on that same host, whatever its address is today.
const DEFAULT_URL =
  Platform.OS === 'web'
    ? isSecureWeb
      ? `${location.origin}/api/v1`
      : `${location.protocol}//${location.hostname}:8806/api/v1`
    : (process.env.EXPO_PUBLIC_API_URL ?? 'http://localhost:8806/api/v1');
let baseUrl = DEFAULT_URL;

/** The server address typed on the login screen; null goes back to the one built into the app. */
export function setBaseUrl(value: string | null) {
  // A browser blocks http calls from an https page, so an old http address saved there is ignored.
  baseUrl = value && !(isSecureWeb && value.startsWith('http:')) ? value : DEFAULT_URL;
}

export const getBaseUrl = () => baseUrl;

export class ApiError extends Error {
  constructor(
    message: string,
    /** 0 means the server could not be reached at all. */
    readonly status: number,
    readonly errors: Record<string, string[]> = {},
  ) {
    super(message);
  }
}

let token: string | null = null;
let onUnauthorized: () => void = () => {};

export function setToken(value: string | null) {
  token = value;
}

export const hasToken = () => token !== null;

export function setUnauthorizedHandler(handler: () => void) {
  onUnauthorized = handler;
}

/** For file downloads, which do not go through api(). */
export const apiUrl = (path: string) => `${baseUrl}/${path}`;
export const authHeaders = (): Record<string, string> => (token ? { Authorization: `Bearer ${token}` } : {});

type Options = {
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
  body?: unknown;
  query?: Record<string, string | number | undefined | null>;
  headers?: Record<string, string>;
  /** Give up after this long and report the server as unreachable. */
  timeoutMs?: number;
};

export async function api<T>(path: string, { method = 'GET', body, query, headers, timeoutMs }: Options = {}): Promise<T> {
  const params = Object.entries(query ?? {})
    .filter(([, value]) => value !== undefined && value !== null && value !== '')
    .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(String(value))}`)
    .join('&');

  const controller = new AbortController();
  const timer = timeoutMs ? setTimeout(() => controller.abort(), timeoutMs) : null;

  let response: Response;
  try {
    response = await fetch(`${baseUrl}/${path}${params ? `?${params}` : ''}`, {
      method,
      signal: controller.signal,
      headers: {
        Accept: 'application/json',
        ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
        ...headers,
      },
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new ApiError('Cannot reach the server. Check the connection.', 0);
  } finally {
    if (timer) clearTimeout(timer);
  }

  const json = await response.json().catch(() => ({}));

  if (!response.ok) {
    if (response.status === 401 && token) {
      onUnauthorized();
    }
    throw new ApiError(json.message ?? `Request failed (${response.status}).`, response.status, json.errors);
  }

  return json as T;
}

export const errorMessage = (error: unknown) =>
  error instanceof Error ? error.message : 'Something went wrong.';
